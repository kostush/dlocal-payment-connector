<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Refund;

class RefundIpnRequest implements RefundIpnRequestInterface
{
    public function __construct(
        private readonly mixed $srcTxid,
        private readonly mixed $pid,
        private readonly mixed $invoiceId,
    ) {}

    public function getSrcTxid(): mixed
    {
        return $this->srcTxid;
    }

    public function getPid(): mixed
    {
        return $this->pid;
    }

    public function getInvoiceId(): mixed
    {
        return $this->invoiceId;
    }
}
