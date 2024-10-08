<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Checkout;

use Checkout\Application\Command\Checkout\UpdateCheckoutTransactionCommandInterface;
use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Exception\NotFinalProviderStatusException;
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactoryInterface;
use Checkout\Application\Services\ApiClient\StatusConverterInterface;
use Checkout\Domain\Api\Checkout\CheckoutTransactionRepositoryInterface;
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use Common\Infrastructure\{
    Exception\EngineClientException,
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,};
use Common\Infrastructure\Services\EngineClientInterface;
use ConnectorCore\Domain\EventDispatcher\EventDispatcherInterface;
use GuzzleHttp\Exception\RequestException;
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;
use PaymentOp\Core\Application\Factory\Identifier\IdentifierFactoryInterface;
use PaymentOp\Core\Infrastructure\Repository\Instrument\TransactionOperationInterface;
use Psr\Log\LoggerInterface;

class UpdateCheckoutTransactionService implements UpdateCheckoutTransactionServiceInterface
{
    use ExceptionTrait;

    public function __construct(
        private readonly EngineClientInterface $engineClient,
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly CredentialsFactoryInterface $credentialsFactory,
        private readonly StatusConverterInterface $statusConverter,
        private readonly CheckoutTransactionRepositoryInterface $checkoutTransactionRepository,
        private readonly TransactionOperationInterface $transactionOperation,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly EventDispatcherInterface $domainDispatcher,
        private readonly LoggerInterface $logger,
        private readonly CheckoutTransactionFactoryInterface $checkoutTransactionFactory,
    ) {}

    public function update(UpdateCheckoutTransactionCommandInterface $updateCheckoutTransactionCommand): void
    {
        try {
            $this->logger->info(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Engine: getTransaction request',
                    $updateCheckoutTransactionCommand->getTxid(),
                ),
                [
                    'txid' => $updateCheckoutTransactionCommand->getTxid(),
                ],
            );

            $engineResponse = $this->engineClient->getTransactionInfo(
                $updateCheckoutTransactionCommand->getTxid(),
            );
        } catch (RequestException $e) {
            $this->logger->error(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Engine: getTransaction exception ' . $e->getMessage(),
                    $updateCheckoutTransactionCommand->getTxid(),
                ),
                [
                    'txid' => $updateCheckoutTransactionCommand->getTxid(),
                ],
            );
            sleep(5);
            $engineResponse = $this->engineClient->getTransactionInfo(
                $updateCheckoutTransactionCommand->getTxid(),
            );
        }

        $this->logger->info(
            sprintf(
                'UPDATE_CHECKOUT_TRANSACTION. ID:%s Engine: getTransaction response ',
                $updateCheckoutTransactionCommand->getTxid(),
            ),
            [
                'txid' => $updateCheckoutTransactionCommand->getTxid(),
                'response' => $engineResponse,
            ],
        );

        if (
            !isset($engineResponse['data']['shopConfig']['API_LOGIN'])
            || !isset($engineResponse['data']['shopConfig']['API_TRANS_KEY'])
            || !isset($engineResponse['data']['shopConfig']['API_SECRET_KEY'])
        ) {
            $this->logger->warning(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Engine: response has incorrect data shopConfig or merchant',
                    $updateCheckoutTransactionCommand->getTxid(),
                ),
                [
                    'txid' => $updateCheckoutTransactionCommand->getTxid(),
                ],
            );

            throw new EngineClientException('Can not retrieve merchant credentials');
        }

        $credentials = $this->credentialsFactory->create(
            $engineResponse['data']['shopConfig']['API_LOGIN'],
            $engineResponse['data']['shopConfig']['API_TRANS_KEY'],
            $engineResponse['data']['shopConfig']['API_SECRET_KEY'],
        );

        try {
            $this->logger->info(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Provider: getInvoice request',
                    $updateCheckoutTransactionCommand->getTxid(),
                ),
                ['txid' => $updateCheckoutTransactionCommand->getTxid()],
            );

            $providerClient = $this->providerClientFactory->createClient($credentials);
            $providerResponse = $providerClient->getInvoice($updateCheckoutTransactionCommand->getPid());
        } catch (ProviderClientException $e) {
            $this->logger->error(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Fail to get Provider invoice',
                    $updateCheckoutTransactionCommand->getTxid(),
                ),
                [
                    'exception' => [
                        'message' => $e->getMessage(),
                        'logContext' => $e->getLogContext(),
                    ],
                ],
            );

            throw $e;
        }

        $checkoutTransaction = $this->checkoutTransactionRepository->findByPid(
            $this->identifierFactory->create($updateCheckoutTransactionCommand->getPid()),
        );

        if (!$checkoutTransaction) {
            $this->logger->warning(
                sprintf(
                    'UPDATE_CHECKOUT_TRANSACTION. ID:%s Transaction with pid not found',
                    $updateCheckoutTransactionCommand->getPid(),
                ),
                ['pid' => $updateCheckoutTransactionCommand->getPid()],
            );

            $this->createTransactionIfMissingDueToConnectorDeploy($engineResponse);
            $checkoutTransaction = $this->checkoutTransactionRepository->findByPid(
                $this->identifierFactory->create($updateCheckoutTransactionCommand->getPid()),
            );
        }

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        if ($engineStatus === TransactionStatusBag::ENGINE_STATUS_SUCCESS) {
            /** @psalm-suppress PossiblyNullReference */
            $checkoutTransaction->toSuccess();
        } elseif ($engineStatus === TransactionStatusBag::ENGINE_STATUS_FAIL) {
            /** @psalm-suppress PossiblyNullReference */
            $checkoutTransaction->toFail();
        } else {
            throw new NotFinalProviderStatusException(sprintf(
                'Not final Provider status = "%s"',
                $providerResponse['status'],
            ));
        }

        $this->transactionOperation->executeFunctionAsTransaction(
            function () use ($checkoutTransaction): void {
                $this->checkoutTransactionRepository->save($checkoutTransaction);
                $this->domainDispatcher->dispatchAggregate($checkoutTransaction);
            },
        );
    }

    private function createTransactionIfMissingDueToConnectorDeploy(array $engineResponse): void
    {
        $data = $engineResponse['data'] ?? throw $this->getInvalidArgumentException([], 'data');
        $txid = $data['identifier'] ?? throw $this->getInvalidArgumentException([], 'identifier');
        $pid = $data['pid'] ?? throw $this->getInvalidArgumentException([], 'pid');
        $order = $data['order'] ?? throw $this->getInvalidArgumentException([], 'order');
        $amount = $order['amount'] ?? throw $this->getInvalidArgumentException([], 'amount');
        $status = $data['status'] ?? throw $this->getInvalidArgumentException([], 'status');
        $currency = $order['currency'] ?? throw $this->getInvalidArgumentException([], 'currency');
        $dataToSave = [
            'txid' => $txid,
            'pid' => $pid,
            'amount' => $amount,
            'currency' => $currency,
        ];

        $checkoutTransaction = $this->checkoutTransactionFactory->create(
            $this->checkoutTransactionRepository->getNextIdentifier(),
            $txid,
            $pid,
            $dataToSave,
            $status,
        );

        $this->transactionOperation->executeFunctionAsTransaction(
            function () use ($checkoutTransaction): void {
                $this->checkoutTransactionRepository->save($checkoutTransaction);
            },
        );
    }
}
