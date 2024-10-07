<?php

declare(strict_types=1);

namespace Checkout\Domain\Event\Checkout;

use Checkout\Domain\Model\ConstantBag\CheckoutTransactionEvents;
use ConnectorCore\Domain\EventDispatcher\DomainEvent;

class CheckoutTransactionStatusChangedToFinishEvent extends DomainEvent
{
    public function __construct(
        private readonly string $checkoutTransactionPid,
    ) {}

    public function getCheckoutTransactionPid(): string
    {
        return $this->checkoutTransactionPid;
    }

    public function getName(): string
    {
        return CheckoutTransactionEvents::STATUS_CHANGED;
    }
}
