<?php

declare(strict_types=1);

namespace Common\Infrastructure\Services;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;

interface ProviderClientInterface
{
    public function createInvoice(CheckoutCommandInterface $command): array;

    public function getInvoice(string $pid): array;

    public function setLastRequest(array $lastRequest): void;

    public function getLastRequest(): array;

    public function getSignature(string $dateTime, array|string $data): string;

    public function createRefund(
        string $txid,
        string $invoiceId,
        string $refundId,
        float $amount,
        string $currency,
        string $type,
    ): array;

    public function getRefund(string $pid): array;
}
