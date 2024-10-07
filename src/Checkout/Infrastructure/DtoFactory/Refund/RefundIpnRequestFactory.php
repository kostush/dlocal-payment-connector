<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Refund;

use Checkout\Infrastructure\Dto\Refund\{
    RefundIpnRequest,
    RefundIpnRequestInterface,};

class RefundIpnRequestFactory implements RefundIpnRequestFactoryInterface
{
    public function create(array $arguments): RefundIpnRequestInterface
    {
        return new RefundIpnRequest(
            $arguments['order_id'] ?? null,
            $arguments['id'] ?? null,
            $arguments['payment_id'] ?? null,
        );
    }
}
