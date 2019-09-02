<?php

namespace Lib;

/**
 * Class ConstantBag
 * @package Lib
 */
class ConstantBag
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUCCESS = 'success';
    public const STATUS_FAIL = 'fail';

    public const DLOCAL_STATUS_PENDING = 'PENDING';
    public const DLOCAL_STATUS_PAID = 'PAID';
    public const DLOCAL_STATUS_REJECTED = 'REJECTED';
    public const DLOCAL_STATUS_CANCELLED = 'CANCELLED';
    public const DLOCAL_STATUS_EXPIRED = 'EXPIRED';
    public const DLOCAL_STATUS_AUTHORIZED = 'AUTHORIZED';
}
