<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Checkout;

use Checkout\Domain\Api\Checkout\CheckoutTransactionSnapshotInterface;
use ConnectorCore\Domain\Api\StatusInterface;
use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};

class CheckoutTransactionSnapshot implements CheckoutTransactionSnapshotInterface
{
    public function __construct(
        private IntIdentifierInterface $identifier,
        private string $txid,
        private string $pid,
        private array $data,
        private StatusInterface $status,
        private DateTimeInterface $dateTime,
    ) {}

    public function getIdentifier(): IntIdentifierInterface
    {
        return $this->identifier;
    }

    public function getTxid(): string
    {
        return $this->txid;
    }

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function getStatus(): StatusInterface
    {
        return $this->status;
    }

    public function getDateTime(): DateTimeInterface
    {
        return $this->dateTime;
    }

    public function toArray(): array
    {
        /** @psalm-suppress PossiblyUndefinedVariable */
        $array['id'] = $this->getIdentifier()->getValue();
        $array['txid'] = $this->getTxid();
        $array['pid'] = $this->getPid();
        $array['data'] = $this->getData();
        $array['status'] = $this->getStatus()->getValue();
        $array['createdAt'] = $this->getDateTime()->getCreatedAt();

        if ($this->getDateTime()->getUpdatedAt() !== null) {
            $array['updatedAt'] = $this->getDateTime()->getUpdatedAt();
        }

        return $array;
    }
}
