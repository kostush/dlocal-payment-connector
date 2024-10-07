<?php

declare(strict_types=1);

namespace Tests\Acceptance\Checkout\Infrastructure\Controller;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactory;
use Checkout\Infrastructure\Repository\Checkout\ORMCheckoutTransactionRepository;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactory,
    Services\ProviderClient};
use PaymentOp\Core\Application\Factory\Identifier\StringIdentifierFactory;
use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;

class CheckoutControllerTest extends BaseAcceptanceTestCase
{
    private $repository;
    private $checoutTransactionFactory;
    private $txid = '10113124-a04f-40c0-9585-ef97007fd370';
    private $pid = 'R-628687-1ac46ffb-7007-4ef8-ad3f-147e0c883467';

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = $this->getContainer()->get(ORMCheckoutTransactionRepository::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(CheckoutTransactionFactory::class);
    }

    public function testCreateCheckout(): void
    {
        $prefix = 'Pid_';
        $providerClientStub = $this->createStub(ProviderClient::class);
        $providerClientStub->method('createInvoice')->willReturn(
            [
                'id' => uniqid($prefix),
                'payment_method_flow' => 'REDIRECT',
                'status' => 'PENDING',
                'status_detail' => 'The payment is pending.',
                'status_code' => '100',
            ],
        );
        $this->getContainer()->set(ProviderClient::class, $providerClientStub);
        $providerClientFactoryStub = $this->createStub(ProviderClientFactory::class);
        $providerClientFactoryStub->method('createClient')->willReturn($providerClientStub);
        $this->getContainer()->set(ProviderClientFactory::class, $providerClientFactoryStub);

        $response = $this->sendRequestFromEngine(
            'POST',
            '/checkout',
            $this->createCheckoutTransactionRequestData(),
        );
        $pid = $response['data']['pid'] ?? null;
        self::assertStringStartsWith($prefix, $pid);

        $responseData = $response['data'];
        self::assertArrayHasKey('pid', $responseData);
        self::assertArrayHasKey('type', $responseData);
        self::assertEquals($responseData['type'], 'REDIRECT_GET');
        self::assertNotEmpty($responseData['checkout']['checkout_response']);
        self::assertEmpty($response['errors']);
    }

    public function testCheckoutRequestValidation(): void
    {
        $response = $this->sendRequestFromEngine('POST', '/checkout', [], Response::HTTP_UNPROCESSABLE_ENTITY);

        self::assertEquals($this->getExpectedValidationErrorData(), $response);
    }

    public function testPollingFailedDueToRequestVilidation(): void
    {
        $response = $this->sendRequestFromEngine(
            'POST',
            '/polling',
            [],
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );

        self::assertEquals($this->getPollingValidationResponse(), $response);
    }

    public function testPollingWhenProviderError(): void
    {
        $this->saveCheckoutTransactionToDb(
            $this->getPollingRequestData()['txid'],
            $this->getPollingRequestData()['pid'],
        );
        $response = $this->sendRequestFromEngine(
            'POST',
            '/polling',
            $this->getPollingRequestData(),
        );
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_PENDING, $response['data']['status']);
        self::assertEquals('GET', $response['data']['form']['method']);
        self::assertEquals($this->getPollingRequestData()['additionalAccessData']['redirect_url'], $response['data']['form']['url']);
    }

    public function testPollingWithPaidStatus(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $this->saveCheckoutTransactionToDb(
            $this->getPollingRequestData()['txid'],
            $this->getPollingRequestData()['pid'],
            [
                'txid' => $this->txid,
                'pid' => $this->pid,
                'amount' => 3,
                'currency' => 'USD',
            ],
        );
        $response = $this->sendRequestFromEngine(
            'POST',
            '/polling',
            $this->getPollingRequestData(),
        );
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $response['data']['status']);
        self::assertEquals('', $response['data']['form']['method']);
        self::assertEquals('', $response['data']['form']['url']);
    }

    public function testPollingWithFailStatus(): void
    {
        $status = 'REJECTED';
        $this->setProviderStub($status);
        $this->saveCheckoutTransactionToDb(
            $this->getPollingRequestData()['txid'],
            $this->getPollingRequestData()['pid'],
            [
                'txid' => $this->txid,
                'pid' => $this->pid,
                'amount' => 3,
                'currency' => 'USD',
            ],
        );
        $response = $this->sendRequestFromEngine(
            'POST',
            '/polling',
            $this->getPollingRequestData(),
        );
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $response['data']['status']);
        self::assertEquals('', $response['data']['form']['method']);
        self::assertEquals('', $response['data']['form']['url']);
    }

    private function saveCheckoutTransactionToDb(
        string $txid,
        string $pid,
        array $data = ['customData' => 'data'],
        string $status = TransactionStatusBag::ENGINE_STATUS_PENDING,
    ): void {
        $checkoutTransaction = $this->checoutTransactionFactory->create(
            $this->repository->getNextIdentifier(),
            $txid,
            $pid,
            $data,
            $status,
        );
        $this->repository->save($checkoutTransaction);
    }

    private function createCheckoutTransactionRequestData()
    {
        return [
            'txid' => 'a9a8cdd0-2587-4b14-8ba4-b1e1c92ea9c6',
            'order' => [
                'id' => '30853435485',
                'amount' => 72.01,
                'currency' => 'USD',
            ],
            'customer' => [
                'name' => 'Agodio',
                'document' => '123-321-123',
                'email' => 'agodio@gmail.com',
                'phone' => '+2253942311971',
            ],

            'payment_method' => [
                'name' => 'paydouk_dlocal_ewallet_pix_via_qr_code_brazil_paydo_wallet',
                'config' => [
                    'fields' => [
                        [
                            'name' => 'email',
                            'type' => 'email',
                            'required' => true,
                        ],
                        [
                            'name' => 'name',
                            'type' => 'text',
                            'required' => true,
                        ],
                    ],
                    'metaType' => 'ewallet',
                    'paymentSystem' => 1,
                    'finalCurrencies' => [
                        'EUR',
                    ],
                    'payment_method_id' => 'PQ',
                ],
                'countries' => [
                    'CA',
                ],
            ],
            'merchant' => [
                'id' => 937516,
                'site' => 'http://empty',
            ],
            'card' => [],

            'resultUrl' => 'https://example.com/result',
            'failUrl' => 'https://example.com/fail',
            'checkStatusUrl' => 'https://example.com/check',

            'shopConfig' => $this->getShopConfig(),
        ];
    }

    private function getExpectedValidationErrorData()
    {
        return [
            'data' => [],
            'errors' => [
                [
                    'message' => 'txid: This value should not be blank.',
                    'code' => 'txid',
                    'meta' => [],
                ],
                [
                    'message' => 'order: This value should not be blank.',
                    'code' => 'order',
                    'meta' => [],
                ],
                [
                    'message' => 'merchant: This value should not be blank.',
                    'code' => 'merchant',
                    'meta' => [],
                ],
                [
                    'message' => 'customer: This value should not be blank.',
                    'code' => 'customer',
                    'meta' => [],
                ],
                [
                    'message' => 'resultUrl: This value should not be blank.',
                    'code' => 'resultUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'failUrl: This value should not be blank.',
                    'code' => 'failUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'checkStatusUrl: This value should not be blank.',
                    'code' => 'checkStatusUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'paymentMethod: This value should not be blank.',
                    'code' => 'paymentMethod',
                    'meta' => [],
                ],
                [
                    'message' => 'shopConfig: This value should not be blank.',
                    'code' => 'shopConfig',
                    'meta' => [],
                ],
            ],
        ];
    }

    private function getPollingValidationResponse()
    {
        return [
            'data' => [],
            'errors' => [
                [
                    'message' => 'txid: This value should not be blank.',
                    'code' => 'txid',
                    'meta' => [],
                ],
                [
                    'message' => 'pid: This value should not be blank.',
                    'code' => 'pid',
                    'meta' => [],
                ],
                [
                    'message' => 'additionalAccessData: This value should not be blank.',
                    'code' => 'additionalAccessData',
                    'meta' => [],
                ],
                [
                    'message' => 'shopConfig: This value should not be blank.',
                    'code' => 'shopConfig',
                    'meta' => [],
                ],
                [
                    'message' => 'failUrl: This value should not be blank.',
                    'code' => 'failUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'resultUrl: This value should not be blank.',
                    'code' => 'resultUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'checkStatusUrl: This value should not be blank.',
                    'code' => 'checkStatusUrl',
                    'meta' => [],
                ],
                [
                    'message' => 'merchant: This value should not be blank.',
                    'code' => 'merchant',
                    'meta' => [],
                ],
            ],
        ];
    }

    private function getShopConfig()
    {
        return [
            'API_SECRET_KEY' => '***secret_key****',
            'API_LOGIN' => '24843',
            'API_TRANS_KEY' => 'api-trans-key',
            'finalCurrencies' => [
                'USD',
            ],
        ];
    }

    private function getPollingRequestData()
    {
        return [
            'txid' => $this->txid,
            'pid' => $this->pid,
            'shopConfig' => $this->getShopConfig(),
            'additionalAccessData' => [
                'redirect_url' => 'https://sandbox.dlocal.com/gmf-apm/payments/M-18d5e26a-d660-488a-9d4c-7069f9351e8e',
            ],
            'resultUrl' => 'https://example.com/result',
            'failUrl' => 'https://example.com/fail',
            'checkStatusUrl' => 'https://example.com/check',
            'merchant' => [
                'id' => 937516,
                'site' => 'http://empty',
            ],
            'successRedirectUrl' => 'https://checkout.paydo.com/v1/checkout/redirect/01d4250b-8793-4023-b14a-9ffc591a6f31/success',
            'failRedirectUrl' => 'https://checkout.paydo.com/v1/checkout/redirect/01d4250b-8793-4023-b14a-9ffc591a6f31/fail',
        ];
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);

        if ($status !== 'error') {
            $providerClientStub->method('getInvoice')->willReturn(
                $this->getProviderResponseData($status),
            );
        } else {
            $providerClientStub->method('getInvoice')->willThrowException(
                new ProviderClientException(
                    'Payment not found',
                    '4000',
                    422,
                ),
            );
        }

        $this->getContainer()->set(ProviderClient::class, $providerClientStub);
        $providerClientFactoryStub = $this->createStub(ProviderClientFactory::class);
        $providerClientFactoryStub->method('createClient')->willReturn($providerClientStub);
        $this->getContainer()->set(ProviderClientFactory::class, $providerClientFactoryStub);
    }

    private function getProviderResponseData(string $status)
    {
        return json_decode(
            '{
                  "id": "' . $this->pid . '",
                  "amount":3.0,
                  "currency":"USD",
                  "payment_method_id":"PQ",
                  "payment_method_type":"TICKET",
                  "payment_method_flow":"REDIRECT",
                  "country":"BR",
                  "created_date":"2024-09-23T16:03:51.000+0000",
                  "status": "' . $status . '",
                  "status_detail":"The payment is pending." ,
                  "status_code":"100",
                  "order_id": "' . $this->txid . '",
                  "description":"Order #1470884",
                  "notification_url":"http://__/dlocal/ipn",
                  "redirect_url":"https://sandbox.dlocal.com/gmf-apm/payments/M-a5754b57-052c-426e-b1a5-d85643b3e86a"
                 }',
            true,
        );
    }
}
