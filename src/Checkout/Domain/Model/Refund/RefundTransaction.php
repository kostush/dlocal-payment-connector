<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Refund;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Domain\Api\Refund\{
    RefundTransactionInterface,
    RefundTransactionSnapshotInterface,
    RefundTransactionStatusInterface};
use Checkout\Domain\ConstantBag\Refund\RefundTransactionStatusBag;
use Checkout\Domain\Event\Refund\RefundTransactionStatusChangedToFinishEvent;
use ConnectorCore\Domain\Model\AggregateRoot;
use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};
use RuntimeException;

class RefundTransaction extends AggregateRoot implements RefundTransactionInterface
{
    private static array $transitionMap = [
        RefundTransactionStatusBag::NEW => [
            RefundTransactionStatusBag::PENDING,
            RefundTransactionStatusBag::SUCCESS,
            RefundTransactionStatusBag::FAIL,
        ],
        RefundTransactionStatusBag::PENDING => [
            RefundTransactionStatusBag::SUCCESS,
            RefundTransactionStatusBag::FAIL,
        ],
        RefundTransactionStatusBag::SUCCESS => [],
        RefundTransactionStatusBag::FAIL => [],
    ];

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

    public function makeSnapshot(): RefundTransactionSnapshotInterface
    {
        return new RefundTransactionSnapshot(
            $this->identifier,
            $this->srcTxid,
            $this->refundId,
            $this->invoiceId,
            $this->pid,
            $this->data,
            $this->status,
            $this->dateTime,
        );
    }

    public function toSuccess(): void
    {
        $this->validateTransitionTo(RefundTransactionStatusBag::SUCCESS);
        $this->status = $this->status->returnUpdated(RefundTransactionStatusBag::SUCCESS);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
        $this->apply(new RefundTransactionStatusChangedToFinishEvent($this->pid));
    }

    public function toFail(): void
    {
        $this->validateTransitionTo(RefundTransactionStatusBag::FAIL);
        $this->status = $this->status->returnUpdated(RefundTransactionStatusBag::FAIL);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
        $this->apply(new RefundTransactionStatusChangedToFinishEvent($this->pid));
    }

    public function toPending(): void
    {
        $this->validateTransitionTo(RefundTransactionStatusBag::PENDING);
        $this->status = $this->status->returnUpdated(RefundTransactionStatusBag::PENDING);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
    }

    public function isFinished(): bool
    {
        $status = $this->status->getValue();

        return $status === TransactionStatusBag::ENGINE_STATUS_SUCCESS
            || $status === TransactionStatusBag::ENGINE_STATUS_FAIL;
    }

    private function validateTransitionTo(string $newStatus): void
    {
        if (in_array($newStatus, self::$transitionMap[$this->status->getValue()], true)) {
            return;
        }

        throw new RuntimeException(
            sprintf(
                'Can not change status from %s to %s',
                $this->status->getValue(),
                $newStatus,
            ),
        );
    }
}
