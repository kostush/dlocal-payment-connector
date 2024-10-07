<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Refund;

use Checkout\Application\Command\Refund\RefundIpnCommandInterface;

interface RefundIpnCommandFactoryInterface
{
    public function create(array $arguments): RefundIpnCommandInterface;
}
