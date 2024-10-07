<?php

declare(strict_types=1);

namespace Checkout\Domain\ConstantBag\Refund;

final class RefundTransactionStatusBag
{
    public const NEW = 'new';
    public const SUCCESS = 'success';
    public const FAIL = 'fail';
    public const PENDING = 'pending';
}
