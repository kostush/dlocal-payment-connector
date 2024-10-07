<?php

declare(strict_types=1);

namespace Checkout\Application\ConstantBag;

final class ExceptionMessage
{
    public const INVALID_CHECKOUT_TRANSACTION_STATUS = 'Origin payment status "%s" is not valid';
    public const INVALID_CHECKOUT_TRANSACTION_PAYMENT_METHOD = 'Origin payment method "%s" is not valid';
    public const INVALID_REFUND_TRANSACTION_STATUS = 'Origin refund status "%s" is not valid';
}
