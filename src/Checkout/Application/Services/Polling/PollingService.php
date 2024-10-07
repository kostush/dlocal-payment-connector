<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Polling;

use Checkout\Application\Command\Polling\PollingCommandInterface;
use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Services\ApiClient\StatusConverterInterface;
use Checkout\Domain\Api\Checkout\CheckoutTransactionRepositoryInterface;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,};
use ConnectorCore\Application\Dto\Checkout\PollingResponseStructureInterface;
use ConnectorCore\Application\DtoFactory\Checkout\PollingResponseStructureFactoryInterface;
use ConnectorCore\Domain\EventDispatcher\EventDispatcherInterface;
use PaymentOp\Core\Application\Factory\Identifier\IdentifierFactoryInterface;
use PaymentOp\Core\Infrastructure\Repository\Instrument\TransactionOperationInterface;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Symfony\Component\HttpFoundation\Request;

class PollingService implements PollingServiceInterface
{
    public function __construct(
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly StatusConverterInterface $statusConverter,
        private readonly CheckoutTransactionRepositoryInterface $checkoutTransactionRepository,
        private readonly TransactionOperationInterface $transactionOperation,
        private readonly PollingResponseStructureFactoryInterface $responseStructureFactory,
        private readonly LoggerInterface $logger,
        private readonly IdentifierFactoryInterface $identifierFactory,
        private readonly EventDispatcherInterface $domainDispatcher,
    ) {}

    public function poll(PollingCommandInterface $pollingCommand): PollingResponseStructureInterface
    {
        $responseFormMethod = '';
        $responseFormFields = [];
        $responseFormUrl = '';

        $providerClient = $this->providerClientFactory->createClient($pollingCommand->getCredentials());

        $this->logger->info(
            sprintf('POLLING. Provider getInvioce by pid = "%s"', $pollingCommand->getPid()),
        );

        /** @psalm-suppress PossiblyNullReference */
        try {
            $providerResponse = $providerClient->getInvoice($pollingCommand->getPid());
        } catch (ProviderClientException $e) {
            $message = $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
            $this->logger->warning(
                'POLLING. Provider getInvoice exception ' . $message,
                $e->getLogContext(),
            );
        }

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        $isPending = $engineStatus === TransactionStatusBag::ENGINE_STATUS_PENDING;
        $isFail = $engineStatus === TransactionStatusBag::ENGINE_STATUS_FAIL;
        $isSuccess = $engineStatus === TransactionStatusBag::ENGINE_STATUS_SUCCESS;

        $additionalData = $pollingCommand->getAdditionalAccessData();

        $checkoutTransaction = $this->checkoutTransactionRepository->findByPid(
            $this->identifierFactory->create($pollingCommand->getPid()),
        );

        if (!$checkoutTransaction) {
            throw new RuntimeException(
                sprintf('POLLING. Transaction with pid %s not found', $pollingCommand->getPid()),
            );
        }

        if ($isPending && !empty($additionalData['redirect_url'])) {
            $responseFormUrl = $additionalData['redirect_url'];
            $responseFormMethod = Request::METHOD_GET;
        } elseif (($isFail || $isSuccess)
            && $engineStatus !== $checkoutTransaction->makeSnapshot()->getStatus()->getValue()) {
            if ($isSuccess) {
                $checkoutTransaction->toSuccess();
            } else {
                $checkoutTransaction->toFail();
            }
            $this->transactionOperation->executeFunctionAsTransaction(
                function () use ($checkoutTransaction): void {
                    $this->checkoutTransactionRepository->save($checkoutTransaction);
                    $this->domainDispatcher->dispatchAggregate($checkoutTransaction);
                },
            );
        }

        return $this->responseStructureFactory->create(
            $engineStatus,
            $responseFormMethod,
            $responseFormUrl,
            $responseFormFields,
        );
    }
}
