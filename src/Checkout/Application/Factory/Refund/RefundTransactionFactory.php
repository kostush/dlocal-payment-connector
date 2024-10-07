<?php

declare(strict_types=1);

namespace Checkout\Application\Factory\Refund;

use Checkout\Domain\Api\Refund\RefundTransactionInterface;
use Checkout\Domain\Model\Refund\{
    RefundTransaction,
    RefundTransactionStatus,};
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;
use PaymentOp\Core\Domain\Model\DateTime;

class RefundTransactionFactory implements RefundTransactionFactoryInterface
{
    public function create(
        IntIdentifierInterface $identifier,
        string $srcTxid,
        string $refundId,
        string $invoiceId,
        string $pid,
        array $data,
        string $status,
    ): RefundTransactionInterface {
        return new RefundTransaction(
            $identifier,
            $srcTxid,
            $refundId,
            $invoiceId,
            $pid,
            $data,
            new RefundTransactionStatus($status),
            new DateTime(time()),
        );
    }
}
