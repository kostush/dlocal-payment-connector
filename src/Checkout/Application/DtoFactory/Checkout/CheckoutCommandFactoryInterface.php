<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Checkout;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;

interface CheckoutCommandFactoryInterface
{
    public function create(array $arguments): CheckoutCommandInterface;
}
