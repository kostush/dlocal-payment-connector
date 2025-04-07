<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Checkout;

use ConnectorCore\Domain\Api\StatusInterface;

interface ProviderStatusInterface extends StatusInterface
{
    public function returnUpdated(string $status): ProviderStatusInterface;

    public function returnWithNewValue(string $value): ProviderStatusInterface;
}
