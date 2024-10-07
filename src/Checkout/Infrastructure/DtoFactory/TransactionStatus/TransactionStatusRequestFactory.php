<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\TransactionStatus;

use Checkout\Infrastructure\Dto\TransactionStatus\TransactionStatusRequest;
use Checkout\Infrastructure\Dto\TransactionStatus\TransactionStatusRequestInterface;

class TransactionStatusRequestFactory
{
    public function create(array $arguments): TransactionStatusRequestInterface
    {
        return new TransactionStatusRequest(
            $arguments['pid'] ?? null,
            $arguments['shopConfig'] ?? null,
        );
    }
}
