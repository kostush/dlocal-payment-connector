<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Ipn;

class IpnRequest implements IpnRequestInterface
{
    public function __construct(
        private readonly mixed $orderId,
        private readonly mixed $id,
    ) {}

    public function getOrderId(): mixed
    {
        return $this->orderId;
    }

    public function getId(): mixed
    {
        return $this->id;
    }
}
