<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Refund;

use Checkout\Infrastructure\Dto\Refund\CreateRefundRequestInterface as BaseCreateRefundRequest;
use PaymentOp\Core\Application\DtoFactory\FactoryInterface;

interface CreateRefundRequestFactoryInterface extends FactoryInterface
{
    public function create(array $arguments): BaseCreateRefundRequest;
}
