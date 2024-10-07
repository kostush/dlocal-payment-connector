<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Refund;

use Checkout\Application\Command\Refund\CreateRefundCommandInterface;

interface CreateRefundCommandFactoryInterface
{
    public function create(array $arguments): CreateRefundCommandInterface;
}
