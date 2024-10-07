<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\ConstantBag;

final class CheckoutTransactionEvents
{
    public const STATUS_CHANGED = 'domain.checkout-transaction.status-changed.event';
}
