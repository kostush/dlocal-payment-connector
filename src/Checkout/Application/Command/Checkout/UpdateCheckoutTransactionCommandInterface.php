<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Checkout;

use PaymentOp\Core\Application\Dto\DtoInterface;

interface UpdateCheckoutTransactionCommandInterface extends DtoInterface
{
    public function getTxid(): string;

    public function getPid(): string;
}
