<?php

use Lib\ConstantBag;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/lib/core.php';

const LOG_DIR = __DIR__ . '/logs';

$stateMap = [
    ConstantBag::DLOCAL_STATUS_PENDING    => ConstantBag::STATUS_PENDING,
    ConstantBag::DLOCAL_STATUS_PAID       => ConstantBag::STATUS_SUCCESS,
    ConstantBag::DLOCAL_STATUS_CANCELLED  => ConstantBag::STATUS_FAIL,
    ConstantBag::DLOCAL_STATUS_REJECTED   => ConstantBag::STATUS_FAIL,
    ConstantBag::DLOCAL_STATUS_EXPIRED    => ConstantBag::STATUS_FAIL,
    ConstantBag::DLOCAL_STATUS_AUTHORIZED => ConstantBag::STATUS_PENDING,
];