<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Refund;

use PaymentOp\Core\Domain\Api\Identifier\{
    IdentifierInterface,
    IntIdentifierInterface,};

interface RefundTransactionRepositoryInterface
{
    public function save(RefundTransactionInterface $refund): void;

    public function getNextIdentifier(): IntIdentifierInterface;

    public function findByPid(IdentifierInterface $pid): ?RefundTransactionInterface;

    public function findBySrcTxid(IdentifierInterface $srcTxid): ?RefundTransactionInterface;

    public function findByRefundId(IdentifierInterface $refundId): ?RefundTransactionInterface;

    /**
     * @return RefundTransactionInterface[]
     */
    public function findByPidsAndStatusAndPeriod(string $status, int $dateFrom, ?int $dateTo, array $pids): array;
}
