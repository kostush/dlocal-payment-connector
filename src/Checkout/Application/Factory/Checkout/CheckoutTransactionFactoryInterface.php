<?php

declare(strict_types=1);

namespace Checkout\Application\Factory\Checkout;

use Checkout\Domain\Api\Checkout\CheckoutTransactionInterface;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;

interface CheckoutTransactionFactoryInterface
{
    public function create(
        IntIdentifierInterface $identifier,
        string $txid,
        string $pid,
        array $data,
        string $status,
    ): CheckoutTransactionInterface;
}
