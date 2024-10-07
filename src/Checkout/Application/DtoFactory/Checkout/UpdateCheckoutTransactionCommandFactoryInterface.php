<?php

namespace Checkout\Application\DtoFactory\Checkout;

use Checkout\Application\Command\Checkout\UpdateCheckoutTransactionCommandInterface;

interface UpdateCheckoutTransactionCommandFactoryInterface
{
    public function create(array $arguments): UpdateCheckoutTransactionCommandInterface;
}
