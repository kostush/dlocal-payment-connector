<?php

declare(strict_types=1);

namespace Checkout\Application\Services\ApiClient;

use Checkout\Application\ConstantBag\{
    ExceptionMessage,
    TransactionStatusBag,};
use Psr\Log\LoggerInterface;

class CheckoutStatusConverter implements StatusConverterInterface
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    /**
     * @psalm-suppress NullableReturnStatement
     */
    public function convertFromOrigin(string $originStatus): string
    {
        $originStatus = strtoupper($originStatus);

        if (!isset($this->statusMapping[$originStatus])) {
            $this->logger->info(sprintf(
                ExceptionMessage::INVALID_CHECKOUT_TRANSACTION_STATUS,
                $originStatus,
            ));

            return TransactionStatusBag::ENGINE_STATUS_PENDING;
        }

        return $this->statusMapping[$originStatus];
    }

    private array $statusMapping = [
        TransactionStatusBag::DLOCAL_STATUS_PENDING => TransactionStatusBag::ENGINE_STATUS_PENDING,
        TransactionStatusBag::DLOCAL_STATUS_PAID => TransactionStatusBag::ENGINE_STATUS_SUCCESS,
        TransactionStatusBag::DLOCAL_STATUS_CANCELLED => TransactionStatusBag::ENGINE_STATUS_FAIL,
        TransactionStatusBag::DLOCAL_STATUS_REJECTED => TransactionStatusBag::ENGINE_STATUS_FAIL,
        TransactionStatusBag::DLOCAL_STATUS_EXPIRED => TransactionStatusBag::ENGINE_STATUS_FAIL,
        TransactionStatusBag::DLOCAL_STATUS_AUTHORIZED => TransactionStatusBag::ENGINE_STATUS_PENDING,
    ];
}
