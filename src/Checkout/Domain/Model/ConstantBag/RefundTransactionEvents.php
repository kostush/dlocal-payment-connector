<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\ConstantBag;

final class RefundTransactionEvents
{
    public const STATUS_CHANGED = 'domain.refund-transaction.status-changed.event';
}
