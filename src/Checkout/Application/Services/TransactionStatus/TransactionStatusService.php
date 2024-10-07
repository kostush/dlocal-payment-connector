<?php

declare(strict_types=1);

namespace Checkout\Application\Services\TransactionStatus;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Dto\TransactionStatus\TransactionStatusResponseStructureInterface;
use Checkout\Application\DtoFactory\TransactionStatus\TransactionStatusResponseFactoryInterface;
use Checkout\Application\Query\TransactionStatus\TransactionStatusQueryInterface;
use Checkout\Application\Services\ApiClient\StatusConverterInterface;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactoryInterface,};
use Psr\Log\LoggerInterface;

class TransactionStatusService implements TransactionStatusServiceInterface
{
    public function __construct(
        private readonly ProviderClientFactoryInterface $providerClientFactory,
        private readonly StatusConverterInterface $statusConverter,
        private readonly TransactionStatusResponseFactoryInterface $transactionStatusResponseFactory,
        private readonly LoggerInterface $logger,
    ) {}

    public function getStatus(TransactionStatusQueryInterface $query): TransactionStatusResponseStructureInterface
    {
        $providerClient = $this->providerClientFactory->createClient($query->getCredentials());

        $this->logger->info(sprintf('Provider getInvioce by pid = "%s"', $query->getPid()));

        /** @psalm-suppress PossiblyNullReference */
        try {
            $providerResponse = $providerClient->getInvoice($query->getPid());
            $currency = $providerResponse['currency'] ?? null;
            $amount = $providerResponse['amount'] ?? null;
        } catch (ProviderClientException $e) {
            $message = $e->getPrevious() ? $e->getPrevious()->getMessage() : $e->getMessage();
            $this->logger->warning(
                'Provider getInvoice exception ' . $message,
                $e->getLogContext(),
            );

            throw $e;
        }

        $engineStatus = !empty($providerResponse['status'])
            ? $this->statusConverter->convertFromOrigin($providerResponse['status'])
            : TransactionStatusBag::ENGINE_STATUS_PENDING;

        return $this->transactionStatusResponseFactory->create(
            [
                'pid' => $query->getPid(),
                'transactionStatus' => $engineStatus,
                'transactionData' => $providerResponse,
                'amount' => $amount,
                'currency' => $currency,
            ],
        );
    }
}
