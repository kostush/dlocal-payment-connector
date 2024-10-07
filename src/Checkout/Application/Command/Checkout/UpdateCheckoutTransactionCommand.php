<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Checkout;

class UpdateCheckoutTransactionCommand implements UpdateCheckoutTransactionCommandInterface
{
    public function __construct(
        private readonly string $txid,
        private readonly string $pid,
    ) {}

    public function getTxid(): string
    {
        return $this->txid;
    }

    public function getPid(): string
    {
        return $this->pid;
    }
}
