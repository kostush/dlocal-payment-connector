<?php

namespace Checkout\Infrastructure\Dto\Ipn;

use PaymentOp\Core\Application\Dto\DtoInterface;

interface IpnRequestInterface extends DtoInterface
{
    public function getOrderId(): mixed;

    public function getId(): mixed;
}
