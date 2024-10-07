<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Ipn;

use Checkout\Infrastructure\Dto\Ipn\{
    IpnRequest,
    IpnRequestInterface,};

class IpnRequestFactory implements IpnRequestFactoryInterface
{
    public function create(array $arguments): IpnRequestInterface
    {
        return new IpnRequest(
            $arguments['order_id'] ?? null,
            $arguments['id'] ?? null,
        );
    }
}
