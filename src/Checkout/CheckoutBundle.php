<?php

declare(strict_types=1);

namespace Checkout;

use Checkout\Infrastructure\DependencyInjection\CheckoutExtension;
use Symfony\Component\DependencyInjection\Extension\ExtensionInterface;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class CheckoutBundle extends Bundle
{
    public function getContainerExtension(): ?ExtensionInterface
    {
        return new CheckoutExtension();
    }
}
