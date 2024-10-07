<?php

namespace Checkout\Application\Services\Checkout;

use Checkout\Application\Command\Checkout\UpdateCheckoutTransactionCommandInterface;

interface UpdateCheckoutTransactionServiceInterface
{
    public function update(UpdateCheckoutTransactionCommandInterface $updateCheckoutTransactionCommand): void;
}
