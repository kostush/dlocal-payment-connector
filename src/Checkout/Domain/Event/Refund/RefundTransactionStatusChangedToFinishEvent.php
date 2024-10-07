<?php

declare(strict_types=1);

namespace Checkout\Domain\Event\Refund;

use Checkout\Domain\Model\ConstantBag\RefundTransactionEvents;
use ConnectorCore\Domain\EventDispatcher\DomainEvent;

class RefundTransactionStatusChangedToFinishEvent extends DomainEvent
{
    public function __construct(
        private readonly string $refundTransactionPid,
    ) {}

    public function getCheckoutTransactionPid(): string
    {
        return $this->refundTransactionPid;
    }

    public function getName(): string
    {
        return RefundTransactionEvents::STATUS_CHANGED;
    }
}
