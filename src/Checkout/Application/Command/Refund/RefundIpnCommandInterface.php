<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Refund;

interface RefundIpnCommandInterface
{
    public function getSrcTxid(): string;

    public function getPid(): string;

    public function getInvoiceId(): string;
}
