<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Checkout;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;
use ConnectorCore\Application\Dto\Checkout\CheckoutResponseStructureInterface;

interface CheckoutServiceInterface
{
    public function create(CheckoutCommandInterface $command): CheckoutResponseStructureInterface;
}
