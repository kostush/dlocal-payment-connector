<?php

declare(strict_types=1);

namespace Checkout\Application\Factory\Checkout;

use Checkout\Domain\Api\Checkout\CheckoutTransactionInterface;
use Checkout\Domain\Model\Checkout\CheckoutTransaction;
use Checkout\Domain\Model\Checkout\Status;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;
use PaymentOp\Core\Domain\Model\DateTime;

class CheckoutTransactionFactory implements CheckoutTransactionFactoryInterface
{
    public function create(
        IntIdentifierInterface $identifier,
        string $txid,
        string $pid,
        array $data,
        string $status,
    ): CheckoutTransactionInterface {
        return new CheckoutTransaction(
            $identifier,
            $txid,
            $pid,
            $data,
            new Status($status),
            new DateTime(time()),
        );
    }
}
