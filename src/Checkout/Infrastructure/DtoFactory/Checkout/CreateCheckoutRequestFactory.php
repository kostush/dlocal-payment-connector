<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Checkout;

use Checkout\Infrastructure\Dto\Checkout\{
    CreateCheckoutRequest,
    CreateCheckoutRequestInterface,};

class CreateCheckoutRequestFactory implements CreateCheckoutRequestFactoryInterface
{
    public function create(array $arguments): CreateCheckoutRequestInterface
    {
        return new CreateCheckoutRequest(
            $arguments['txid'] ?? null,
            $arguments['order'] ?? null,
            $arguments['merchant'] ?? null,
            $arguments['customer'] ?? null,
            $arguments['resultUrl'] ?? null,
            $arguments['failUrl'] ?? null,
            $arguments['checkStatusUrl'] ?? null,
            $arguments['card'] ?? null,
            $arguments['payment_method'] ?? null,
            $arguments['shopConfig'] ?? null,
            $arguments['successRedirectUrl'] ?? null,
            $arguments['failRedirectUrl'] ?? null,
        );
    }
}
