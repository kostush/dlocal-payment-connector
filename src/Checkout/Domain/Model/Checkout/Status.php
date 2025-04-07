<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Checkout;

use Checkout\Domain\Api\Checkout\ProviderStatusInterface;
use ConnectorCore\Domain\Api\StatusInterface;

class Status implements ProviderStatusInterface
{
    private readonly string $value;

    public function __construct(string $value)
    {
        $this->value = strtolower($value);
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function equals(StatusInterface|string $status): bool
    {
        if ($status instanceof StatusInterface) {
            $status = $status->getValue();
        }

        return $this->value === $status;
    }

    public function returnUpdated(string $status): ProviderStatusInterface
    {
        return new self($status);
    }

    public function returnWithNewValue(string $value): ProviderStatusInterface
    {
        return new self($value);
    }
}
