<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Refund;

use Checkout\Application\Command\Refund\RefundIpnCommandInterface;

interface UpdateRefundTransactionServiceInterface
{
    public function update(RefundIpnCommandInterface $command): void;
}
