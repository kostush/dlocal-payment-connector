<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Refund;

use ConnectorCore\Domain\Api\StatusInterface;

interface RefundTransactionStatusInterface extends StatusInterface
{
    public function returnUpdated(string $status): RefundTransactionStatusInterface;

    public function equals(StatusInterface|string $status): bool;
}
