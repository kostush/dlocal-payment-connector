<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Checkout;

use ConnectorCore\Domain\Api\StatusInterface;
use PaymentOp\Core\Domain\Api\{
    DateTimeInterface,
    Identifier\IntIdentifierInterface,};

interface CheckoutTransactionSnapshotInterface
{
    public function getIdentifier(): IntIdentifierInterface;

    public function getTxid(): string;

    public function getPid(): string;

    public function getData(): array;

    public function getStatus(): StatusInterface;

    public function getDateTime(): DateTimeInterface;
}
