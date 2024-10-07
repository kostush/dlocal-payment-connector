<?php

declare(strict_types=1);

namespace Checkout\Application\Services\TransactionStatus;

use Checkout\Application\Dto\TransactionStatus\TransactionStatusResponseStructureInterface;
use Checkout\Application\Query\TransactionStatus\TransactionStatusQueryInterface;

interface TransactionStatusServiceInterface
{
    public function getStatus(TransactionStatusQueryInterface $query): TransactionStatusResponseStructureInterface;
}
