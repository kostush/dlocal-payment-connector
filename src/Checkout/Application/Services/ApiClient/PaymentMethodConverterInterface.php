<?php

declare(strict_types=1);

namespace Checkout\Application\Services\ApiClient;

interface PaymentMethodConverterInterface
{
    /**
     * Convert Payment method from origin (Engine ) to target (Provider) status.
     *
     * @return string Engine status
     */
    public function convertFromOrigin(string $paymentMethod): string;
}
