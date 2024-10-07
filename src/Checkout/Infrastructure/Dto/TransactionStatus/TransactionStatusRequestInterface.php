<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\TransactionStatus;

interface TransactionStatusRequestInterface
{
    public function getPid(): mixed;

    public function getShopConfig(): mixed;
}
