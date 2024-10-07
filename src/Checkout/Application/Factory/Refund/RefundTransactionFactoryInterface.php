<?php

declare(strict_types=1);

namespace Checkout\Application\Factory\Refund;

use Checkout\Domain\Api\Refund\RefundTransactionInterface;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;

interface RefundTransactionFactoryInterface
{
    public function create(
        IntIdentifierInterface $identifier,
        string $srcTxid,
        string $refundId,
        string $invoiceId,
        string $pid,
        array $data,
        string $status,
    ): RefundTransactionInterface;
}
