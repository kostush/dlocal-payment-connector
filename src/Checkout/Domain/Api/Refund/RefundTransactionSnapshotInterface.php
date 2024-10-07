<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Refund;

use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};

interface RefundTransactionSnapshotInterface
{
    public function getIdentifier(): IntIdentifierInterface;

    public function getSrcTxid(): string;

    public function getRefundId(): string;

    public function getInvoiceId(): string;

    public function getPid(): string;

    public function getData(): array;

    public function getStatus(): RefundTransactionStatusInterface;

    public function getDateTime(): DateTimeInterface;
}
