<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Refund;

use Checkout\Domain\Api\Refund\{
    RefundTransactionSnapshotInterface,
    RefundTransactionStatusInterface};
use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};

class RefundTransactionSnapshot implements RefundTransactionSnapshotInterface
{
    public function __construct(
        private IntIdentifierInterface $identifier,
        private string $srcTxid,
        private string $refundId,
        private string $invoiceId,
        private string $pid,
        private array $data,
        private RefundTransactionStatusInterface $status,
        private DateTimeInterface $dateTime,
    ) {}

    public function getIdentifier(): IntIdentifierInterface
    {
        return $this->identifier;
    }

    public function getSrcTxid(): string
    {
        return $this->srcTxid;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function getInvoiceId(): string
    {
        return $this->invoiceId;
    }

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getStatus(): RefundTransactionStatusInterface
    {
        return $this->status;
    }

    public function getDateTime(): DateTimeInterface
    {
        return $this->dateTime;
    }
}
