<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\TransactionStatus;

use Checkout\Infrastructure\Dto\TransactionStatus\TransactionStatusRequestInterface;

interface TransactionStatusRequestFactoryInterface
{
    public function create(array $arguments): TransactionStatusRequestInterface;
}
