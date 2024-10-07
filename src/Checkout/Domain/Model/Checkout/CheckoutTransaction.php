<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Checkout;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Domain\Api\Checkout\{
    CheckoutTransactionInterface,
    CheckoutTransactionSnapshotInterface,};
use Checkout\Domain\Api\Checkout\ProviderStatusInterface;
use Checkout\Domain\ConstantBag\Checkout\CheckoutTransactionStatus;
use Checkout\Domain\Event\Checkout\CheckoutTransactionStatusChangedToFinishEvent;
use ConnectorCore\Domain\Model\AggregateRoot;
use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};

class CheckoutTransaction extends AggregateRoot implements CheckoutTransactionInterface
{
    public function __construct(
        private IntIdentifierInterface $identifier,
        private string $txid,
        private string $pid,
        private array $data,
        private ProviderStatusInterface $status,
        private DateTimeInterface $dateTime,
    ) {}

    public function getIdentifier(): IntIdentifierInterface
    {
        return $this->identifier;
    }

    public function makeSnapshot(): CheckoutTransactionSnapshotInterface
    {
        return new CheckoutTransactionSnapshot(
            $this->identifier,
            $this->txid,
            $this->pid,
            $this->data,
            $this->status,
            $this->dateTime,
        );
    }

    public function toSuccess(): void
    {
        $this->status = $this->status->returnUpdated(CheckoutTransactionStatus::SUCCESS);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
        $this->apply(new CheckoutTransactionStatusChangedToFinishEvent($this->pid));
    }

    public function toFail(): void
    {
        $this->status = $this->status->returnUpdated(CheckoutTransactionStatus::FAIL);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
        $this->apply(new CheckoutTransactionStatusChangedToFinishEvent($this->pid));
    }

    public function toPending(): void
    {
        $this->status = $this->status->returnUpdated(CheckoutTransactionStatus::PENDING);
        $this->dateTime = $this->dateTime->returnUpdateDateTime();
    }

    public function isFinished(): bool
    {
        $status = $this->status->getValue();

        return $status === TransactionStatusBag::ENGINE_STATUS_SUCCESS
            || $status === TransactionStatusBag::ENGINE_STATUS_FAIL;
    }
}
