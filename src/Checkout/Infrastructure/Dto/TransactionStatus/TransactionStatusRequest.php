<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\TransactionStatus;

class TransactionStatusRequest implements TransactionStatusRequestInterface
{
    public function __construct(
        private readonly mixed $pid,
        private readonly mixed $shopConfig,
    ) {}

    public function getPid(): mixed
    {
        return $this->pid;
    }

    public function getShopConfig(): mixed
    {
        return $this->shopConfig;
    }
}
