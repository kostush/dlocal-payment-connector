<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\TransactionStatus;

use Checkout\Application\Query\TransactionStatus\TransactionStatusQueryInterface;

interface TransactionStatusQueryFactoryInterface
{
    public function create(array $arguments): TransactionStatusQueryInterface;
}
