<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Checkout;

use ConnectorCore\Domain\Api\AggregateRootInterface;
use PaymentOp\Core\Domain\Api\EntityInterface;
use PaymentOp\Core\Domain\Api\Identifier\IntIdentifierInterface;

interface CheckoutTransactionInterface extends EntityInterface, AggregateRootInterface
{
    public function getIdentifier(): IntIdentifierInterface;

    public function makeSnapshot(): CheckoutTransactionSnapshotInterface;

    public function toSuccess(): void;

    public function toFail(): void;

    public function isFinished(): bool;
}
