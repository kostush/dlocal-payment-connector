<?php

declare(strict_types=1);

namespace Checkout\Domain\ConstantBag\Checkout;

final class CheckoutTransactionStatus
{
    public const NEW = 'new';
    public const SUCCESS = 'success';
    public const FAIL = 'fail';
    public const PENDING = 'pending';
}
