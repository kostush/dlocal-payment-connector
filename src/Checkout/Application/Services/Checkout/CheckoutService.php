<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Checkout;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;
use Checkout\Application\ConstantBag\{
    ErrorCodes,
    TransactionStatusBag,};
use Checkout\Application\Exception\CheckoutTransactionAlreadyExistException;
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactoryInterface;
use Checkout\Application\Services\ApiClient\StatusConverterInterface;
use Checkout\Domain\Api\Checkout\CheckoutTransactionRepositoryInterface;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,};
use ConnectorCore\Application\Dto\Checkout\CheckoutResponseStructureInterface;
use ConnectorCore\Application\DtoFactory\Checkout\CheckoutResponseStructureFactoryInterface;
use PaymentOp\Core\Application\Factory\Identifier\IdentifierFactoryInterface;
use PaymentOp\Core\Infrastructure\Repository\Instrument\TransactionOperationInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Response;

class CheckoutService implements CheckoutServiceInterface
{
    public function __construct(
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly CheckoutResponseStructureFactoryInterface $checkoutResponseFactory,
        private readonly CheckoutTransactionRepositoryInterface $checkoutTransactionRepository,
        private readonly CheckoutTransactionFactoryInterface $checkoutTransactionFactory,
        private readonly TransactionOperationInterface $transactionOperation,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly LoggerInterface $logger,
        private readonly StatusConverterInterface $statusConverter,
    ) {}

    public function create(CheckoutCommandInterface $command): CheckoutResponseStructureInterface
    {
        $checkoutTransaction = $this->checkoutTransactionRepository
            ->findByTxid($this->identifierFactory->create($command->getTxid()))
        ;

        if ($checkoutTransaction) {
            throw new CheckoutTransactionAlreadyExistException(sprintf(
                'Checkout transaction with txid = "%s" already exist',
                $command->getTxid(),
            ));
        }

        try {
            $providerClient = $this->providerClientFactory->createClient($command->getCredentials());
            $providerResponse = $providerClient->createInvoice($command);
        } catch (ProviderClientException $e) {
            $this->logger->warning(
                'Fail to create Provider invoice ' . $e->getMessage(),
            );

            throw $e;
        }

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        if ($engineStatus === TransactionStatusBag::ENGINE_STATUS_FAIL || empty($providerResponse['id'])) {
            $code = $providerResponse['status_code'] ?? ErrorCodes::SERVER_ERROR;
            $msg = ErrorCodes::postProcessErrorMessage($code, $providerResponse['status_detail'] ?? 'Invalid response');

            $this->logger->error($msg, ['response' => $providerResponse]);

            throw new ProviderClientException(
                $msg,
                $code,
                Response::HTTP_BAD_REQUEST,
                [
                    'txid' => $command->getTxid(),
                    'response' => $providerResponse,
                ],
            );
        }

        $checkoutLogs = [
            'checkout_request' => $providerClient->getLastRequest(),
            'checkout_response' => $providerResponse,
        ];
        $nextPointDataset = [];

        if (isset($providerResponse['redirect_url'])) {
            $nextPointDataset = [
                'redirect_url' => $providerResponse['redirect_url'],
            ];
        }

        $data = [
            'txid' => $command->getTxid(),
            'pid' => $providerResponse['id'],
            'amount' => $command->getMoney()->getRealAmount(),
            'currency' => $command->getMoney()->getCurrency()->getCurrencyCode(),
        ];

        $checkoutTransaction = $this->checkoutTransactionFactory->create(
            $this->checkoutTransactionRepository->getNextIdentifier(),
            $command->getTxid(),
            $providerResponse['id'],
            $data,
            $engineStatus,
        );

        $this->transactionOperation->executeFunctionAsTransaction(
            function () use ($checkoutTransaction): void {
                $this->checkoutTransactionRepository->save($checkoutTransaction);
            },
        );

        return $this->checkoutResponseFactory->create($providerResponse['id'], $nextPointDataset, $checkoutLogs);
    }
}
