<?php

declare(strict_types=1);

namespace Checkout\Application\Services\ApiClient;

interface StatusConverterInterface
{
    /**
     * Convert status from origin (Provider) to target (Engine) status.
     *
     * @return string Engine status
     */
    public function convertFromOrigin(string $originStatus): string;
}
