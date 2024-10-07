<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Refund;

class RefundIpnCommand implements RefundIpnCommandInterface
{
    public function __construct(
        private readonly string $srcTxid,
        private readonly string $pid,
        private readonly string $invoiceId,
    ) {}

    public function getSrcTxid(): string
    {
        return $this->srcTxid;
    }

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getInvoiceId(): string
    {
        return $this->invoiceId;
    }
}
