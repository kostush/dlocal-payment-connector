<?php

declare(strict_types=1);

namespace Checkout\Domain\Model\Refund;

use Checkout\Domain\Api\Refund\RefundTransactionStatusInterface;
use ConnectorCore\Domain\Api\StatusInterface;

class RefundTransactionStatus implements RefundTransactionStatusInterface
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

    public function returnUpdated(string $status): RefundTransactionStatusInterface
    {
        return new self($status);
    }

    public function returnWithNewValue(string $value): StatusInterface
    {
        // TODO: Implement returnWithNewValue() method.
    }
}
