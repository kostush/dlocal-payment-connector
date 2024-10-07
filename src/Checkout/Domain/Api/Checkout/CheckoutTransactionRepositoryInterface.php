<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Checkout;

use PaymentOp\Core\Domain\Api\Identifier\{
    IdentifierInterface,
    IntIdentifierInterface,};

interface CheckoutTransactionRepositoryInterface
{
    public function save(CheckoutTransactionInterface $checkout): void;

    public function getNextIdentifier(): IntIdentifierInterface;

    public function findByTxid(IdentifierInterface $txid): ?CheckoutTransactionInterface;

    public function findByPid(IdentifierInterface $pid): ?CheckoutTransactionInterface;

    /**
     * @return CheckoutTransactionInterface[]
     */
    public function findByPidsAndStatusAndPeriod(string $status, int $dateFrom, ?int $dateTo, array $pids): array;
}
