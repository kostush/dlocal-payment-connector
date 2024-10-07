<?php


declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Refund;

use Checkout\Infrastructure\Dto\Refund\RefundIpnRequestInterface;

interface RefundIpnRequestFactoryInterface
{
    public function create(array $arguments): RefundIpnRequestInterface;
}
