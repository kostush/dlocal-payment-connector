<?php

declare(strict_types=1);

namespace Checkout\Application\Dto\TransactionStatus;

interface TransactionStatusResponseStructureInterface
{
    public function getPid(): string;

    public function getTransactionStatus(): string;

    public function getTransactionData(): array;

    public function getAmount(): ?float;

    public function getCurrency(): ?string;
}
