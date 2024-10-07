<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Refund;

interface RefundIpnRequestInterface
{
    public function getSrcTxid(): mixed;

    public function getPid(): mixed;

    public function getInvoiceId(): mixed;
}
