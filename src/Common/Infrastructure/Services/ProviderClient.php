<?php

declare(strict_types=1);

namespace Common\Infrastructure\Services;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;
use Checkout\Application\ConstantBag\ErrorCodes;
use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Services\ApiClient\PaymentMethodConverterInterface;
use Common\Application\Dto\ApiClient\CredentialsInterface;
use Common\Infrastructure\Exception\ProviderClientException;
use DateTimeImmutable;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ProviderClient implements ProviderClientInterface
{
    private array $lastRequest = [];

    public function __construct(
        private readonly Client $client,
        private readonly LoggerInterface $logger,
        private readonly CredentialsInterface $credentials,
        private readonly string $notificationUrl,
        private readonly string $refundNotificationUrl,
        private readonly PaymentMethodConverterInterface $paymentMethodConverter,
    ) {}

    public function createInvoice(CheckoutCommandInterface $command): array
    {
        $paymentMethodName = str_replace(
            ['_top_up', '_paydo_wallet', '_new_log_checkout', ' '],
            ['', '', ''],
            $command->getPaymentMethod()['name'],
        );

        if (!is_string($paymentMethodName)) {
            $paymentMethodName = '';
        }
        $requestData = [
            'amount' => $command->getMoney()->getRealAmount(),
            'currency' => $command->getMoney()->getCurrency()->getCurrencyCode(),
            'country' => $command->getPaymentMethod()['countries'][0],
            'order_id' => $command->getTxid(),
            'notification_url' => $this->notificationUrl,
            'callback_url' => $command->getResultUrl(),
            'payer' => [
                'name' => $command->getCustomer()->getName(),
                'email' => $command->getCustomer()->getEmail(),
                'document' => $command->getCustomer()->getDocument(),
                'phone' => $command->getCustomer()->getPhone(),
            ],
            'description' => 'Order #' . $command->getOrderId(),
            'payment_method_flow' => $command->getCard() ? 'DIRECT' : 'REDIRECT',
            'payment_method_id' => $command->getPaymentMethod()['config']['payment_method_id']
                ?? $this->paymentMethodConverter->convertFromOrigin($paymentMethodName),
        ];

        if (
            !empty($command->getCustomer()->getAddressSity())
            && !empty($command->getCustomer()->getAddressStreet())
            && !empty($command->getCustomer()->getAddressNumber())
        ) {
            $requestData['payer']['address'] = [
                'city' => $command->getCustomer()->getAddressSity(),
                'street' => $command->getCustomer()->getAddressStreet(),
                'number' => $command->getCustomer()->getAddressNumber(),
            ];
        }

        $this->logger->info('Provider createInvoice. REQUEST', $requestData);

        $response = $this->sendRequest('payments', $requestData);

        $this->logger->info('Provider createInvoice. RESPONSE', $response);

        return $response;
    }

    public function getSignature(string $dateTime, array|string $data): string
    {
        if (empty($data)) {
            $data = '';
        } elseif (is_array($data)) {
            $data = json_encode($data);
        }

        return hash_hmac(
            'sha256',
            $this->credentials->getApiLogin() . $dateTime . $data,
            $this->credentials->getApiSecretKey(),
        );
    }

    /**
     * @throws ProviderClientException
     */
    public function sendRequest(string $path, array $data = []): array
    {
        $this->setLastRequest($data);

        $dateTime = new DateTimeImmutable();
        $dateTime = $dateTime->format('c');
        $signature = $this->getSignature($dateTime, $data);

        $headers = [
            'X-Date' => $dateTime,
            'X-Login' => $this->credentials->getApiLogin(),
            'X-Trans-Key' => $this->credentials->getApiTransKey(),
            'X-Version' => '2.1',
            'User-Agent' => 'PayOp',
            'Authorization' => 'V2-HMAC-SHA256, Signature: ' . $signature,
        ];

        $logContext = [
            'path' => $path,
            'headers' => $headers,
            'payment_request' => $data,
        ];

        $this->logger->debug('Provider REQUEST ', $logContext);

        try {
            $response = $data
                ? $this->client->post($path, [
                    RequestOptions::HEADERS => $headers,
                    RequestOptions::JSON => $data,
                ])
                : $this->client->get($path, [
                    RequestOptions::HEADERS => $headers,
                ]);
        } catch (RequestException $e) {
            $this->logger->error($e->getMessage(), $logContext);

            throw $this->handleRequestException($e, $logContext);
        } catch (Throwable $e) {
            $logContext['trace'] = $e->getTrace();

            throw new ProviderClientException(
                'Internal error. Please contact support.',
                ErrorCodes::CONNECTOR_INTERNAL_ERROR,
                Response::HTTP_INTERNAL_SERVER_ERROR,
                $logContext,
                $e,
            );
        }

        $contents = $response->getBody()->getContents();
        $response = [];

        if ($contents) {
            $response = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        }

        return $response ?? [];
    }

    private function handleRequestException(
        RequestException $requestException,
        array $logContext,
    ): ProviderClientException {
        $response = $requestException->getResponse();
        $message = 'Unable to create or process payment';
        $code = ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST;

        if ($response) {
            $contents = $response->getBody()->getContents();
            $logContext['response'] = $contents;
            $contents = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);

            if (!empty($contents['code'])) {
                $code = (string) $contents['code'];
            }

            if (!empty($contents['message'])) {
                $message = $contents['message'];
            }
        }


        return new ProviderClientException(
            $message,
            $code,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            $logContext,
            $requestException,
        );
    }

    /**
     * @throws ProviderClientException
     */
    public function getInvoice(string $pid): array
    {
        $this->logger->info('Provider getInvoice. REQUEST', [$pid]);

        $response = $this->sendRequest('payments/' . $pid);

        $this->logger->info('Provider getInvoice. RESPONSE', $response);

        return $response;
    }

    /**
     * @throws ProviderClientException
     */
    public function getRefund(string $pid): array
    {
        $this->logger->info('Provider getRefund REQUEST', [$pid]);

        $response = $this->sendRequest('refunds/' . $pid);

        $this->logger->info('Provider getRefund RESPONSE', $response);

        return $response;
    }

    public function getLastRequest(): array
    {
        return $this->lastRequest;
    }

    public function setLastRequest(array $lastRequest): void
    {
        $this->lastRequest = $lastRequest;
    }

    public function createRefund(
        string $txid,
        string $invoiceId,
        string $refundId,
        float $amount,
        string $currency,
        string $type,
    ): array {
        $invoice = $this->getInvoice($invoiceId);
        $logContext = [
            'invoiceId' => $invoiceId,
            'amount' => $amount,
            'currency' => $currency,
            'invoice' => $invoice,
        ];

        $requestData = [
            'payment_id' => $invoiceId,
            'description' => 'Refund #' . $refundId,
            'notification_url' => $this->refundNotificationUrl,
        ];

        if (empty($type) || $type !== 'full') {
            $this->validateRefundInvoice($invoice, $amount, $currency, $logContext);
            $requestData['amount'] = $amount;
            $requestData['currency'] = $currency;
        }

        $this->logger->info('Provider createRefund. REQUEST', $requestData);

        $response = $this->sendRequest('refunds', $requestData);

        $this->logger->info('Provider createRefund. RESPONSE', $response);

        return $response;
    }

    private function validateRefundInvoice(array $invoice, float $amount, string $currency, array $logContext): void
    {
        if ($invoice['status'] !== TransactionStatusBag::DLOCAL_STATUS_PAID) {
            throw new ProviderClientException(
                'Unable create refund for unpaid invoice',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext,
            );
        }

        if ($invoice['amount'] < $amount) {
            throw new ProviderClientException(
                'Unable create refund for amount bigger than invoice amount',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext,
            );
        }

        if ($invoice['currency'] !== $currency) {
            throw new ProviderClientException(
                'Unable create refund for currency different from invoice currency',
                ErrorCodes::CONNECTOR_UNPROCESSABLE_REQUEST,
                Response::HTTP_UNPROCESSABLE_ENTITY,
                $logContext,
            );
        }
    }
}
