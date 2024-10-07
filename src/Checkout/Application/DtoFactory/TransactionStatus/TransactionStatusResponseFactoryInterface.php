<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\TransactionStatus;

use Checkout\Application\Dto\TransactionStatus\TransactionStatusResponseStructureInterface;

interface TransactionStatusResponseFactoryInterface
{
    public function create(array $arguments): TransactionStatusResponseStructureInterface;
}
