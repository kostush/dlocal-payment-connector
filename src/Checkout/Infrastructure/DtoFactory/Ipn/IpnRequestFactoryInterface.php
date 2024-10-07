<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Ipn;

use Checkout\Infrastructure\Dto\Ipn\IpnRequestInterface;

interface IpnRequestFactoryInterface
{
    public function create(array $arguments): IpnRequestInterface;
}
