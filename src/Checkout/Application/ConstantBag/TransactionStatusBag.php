<?php

declare(strict_types=1);

namespace Checkout\Application\ConstantBag;

final class TransactionStatusBag
{
    public const ENGINE_STATUS_NEW = 'new';
    public const ENGINE_STATUS_PENDING = 'pending';
    public const ENGINE_STATUS_SUCCESS = 'success';
    public const ENGINE_STATUS_FAIL = 'fail';

    public const DLOCAL_STATUS_PENDING = 'PENDING';
    public const DLOCAL_STATUS_PAID = 'PAID';
    public const DLOCAL_STATUS_REJECTED = 'REJECTED';
    public const DLOCAL_STATUS_CANCELLED = 'CANCELLED';
    public const DLOCAL_STATUS_EXPIRED = 'EXPIRED';
    public const DLOCAL_STATUS_AUTHORIZED = 'AUTHORIZED';
    public const DLOCAL_STATUS_SUCCESS = 'SUCCESS';
}
