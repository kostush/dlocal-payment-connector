<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Refund;

use Checkout\Application\{
    ConstantBag\TransactionStatusBag,
    Exception\NotFinalProviderStatusException,
    Exception\RefundTransactionDidNotExistException,};
use Checkout\Application\Command\Refund\RefundIpnCommandInterface;
use Checkout\Application\Services\ApiClient\StatusConverterInterface;
use Checkout\Domain\Api\Refund\RefundTransactionRepositoryInterface;
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use Common\Infrastructure\{
    Exception\EngineClientException,
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,
    Services\EngineClientInterface,};
use ConnectorCore\Domain\EventDispatcher\EventDispatcherInterface;
use GuzzleHttp\Exception\RequestException;
use PaymentOp\Core\{
    Application\Factory\Identifier\IdentifierFactoryInterface,
    Infrastructure\Repository\Instrument\TransactionOperationInterface,};
use Psr\Log\LoggerInterface;

class UpdateRefundTransactionService implements UpdateRefundTransactionServiceInterface
{
    public function __construct(
        private readonly EngineClientInterface $engineClient,
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly CredentialsFactoryInterface $credentialsFactory,
        private readonly StatusConverterInterface $statusConverter,
        private readonly RefundTransactionRepositoryInterface $refundTransactionRepository,
        private readonly TransactionOperationInterface $transactionOperation,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly EventDispatcherInterface $domainDispatcher,
        private readonly LoggerInterface $logger,
    ) {}

    public function update(RefundIpnCommandInterface $command): void
    {
        $refundTransaction = $this->refundTransactionRepository->findByPid(
            $this->identifierFactory->create($command->getPid()),
        );

        if (!$refundTransaction) {
            $this->logger->warning(
                sprintf('Refund transaction with  pid %s = did not exist', $command->getPid()),
                [
                    'InvoiceId' => $command->getInvoiceId(),
                ],
            );

            throw new RefundTransactionDidNotExistException(
                sprintf('Refund transaction with pid %s = did not exist', $command->getPid()),
            );
        }

        $srcTxid = $command->getSrcTxid();

        try {
            $this->logger->info('Engine: getTransaction request', ['src_txid' => $srcTxid]);
            $engineResponse = $this->engineClient->getTransactionInfo($srcTxid);
        } catch (RequestException $e) {
            $this->logger->error(
                sprintf('SRC_TXID:%s Engine: getTransaction exception ' . $e->getMessage(), $srcTxid),
                ['src_txid' => $srcTxid],
            );
            sleep(5);
            $engineResponse = $this->engineClient->getTransactionInfo($srcTxid);
        }

        $this->logger->info(
            sprintf(
                'SRC_TXID:%s Engine: getTransaction response ',
                $srcTxid,
            ),
            [
                'txid' => $srcTxid,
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
                    'SRC_TXID:%s Engine: response has incorrect data shopConfig or merchant',
                    $srcTxid,
                ),
                ['src_txid' => $srcTxid],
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
                    'SRC_TXID:%s Provider: getRefund request',
                    $srcTxid,
                ),
                ['refundId' => $command->getPid()],
            );

            $providerClient = $this->providerClientFactory->createClient($credentials);
            $providerResponse = $providerClient->getRefund($command->getPid());
        } catch (ProviderClientException $e) {
            $this->logger->error(
                sprintf('SRC_TXID:%s Provider. Fail to get refund with id = %s', $srcTxid, $command->getPid()),
                [
                    'exception' => [
                        'message' => $e->getMessage(),
                        'logContext' => $e->getLogContext(),
                    ],
                ],
            );

            throw $e;
        }

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        if ($engineStatus === TransactionStatusBag::ENGINE_STATUS_SUCCESS) {
            $refundTransaction->toSuccess();
        } elseif ($engineStatus === TransactionStatusBag::ENGINE_STATUS_FAIL) {
            $refundTransaction->toFail();
        } else {
            throw new NotFinalProviderStatusException(sprintf(
                'Not final Provider status = "%s"',
                $providerResponse['status'],
            ));
        }
        $this->transactionOperation->executeFunctionAsTransaction(
            function () use ($refundTransaction): void {
                $this->refundTransactionRepository->save($refundTransaction);
                $this->domainDispatcher->dispatchAggregate($refundTransaction);
            },
        );
    }
}
