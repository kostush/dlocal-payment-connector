<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Checkout;

use Checkout\Infrastructure\Dto\Checkout\CreateCheckoutRequestInterface;

interface CreateCheckoutRequestFactoryInterface
{
    public function create(array $arguments): CreateCheckoutRequestInterface;
}
