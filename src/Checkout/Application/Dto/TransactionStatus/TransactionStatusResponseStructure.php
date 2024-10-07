<?php

declare(strict_types=1);

namespace Checkout\Application\Dto\TransactionStatus;

class TransactionStatusResponseStructure implements TransactionStatusResponseStructureInterface
{
    public function __construct(
        private readonly string $pid,
        private readonly string $transactionStatus,
        private readonly array $transactionData = [],
        private readonly ?float $amount = null,
        private readonly ?string $currency = null,
    ) {}

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getTransactionStatus(): string
    {
        return $this->transactionStatus;
    }

    public function getTransactionData(): array
    {
        return $this->transactionData;
    }

    public function getAmount(): ?float
    {
        return $this->amount;
    }

    public function getCurrency(): ?string
    {
        return $this->currency;
    }
}
