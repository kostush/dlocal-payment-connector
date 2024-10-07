<?php

declare(strict_types=1);

namespace Checkout\Domain\Api\Refund;

use ConnectorCore\Domain\Api\AggregateRootInterface;
use PaymentOp\Core\Domain\Api\{
    EntityInterface,
    Identifier\IntIdentifierInterface,};

interface RefundTransactionInterface extends EntityInterface, AggregateRootInterface
{
    public function getIdentifier(): IntIdentifierInterface;

    public function makeSnapshot(): RefundTransactionSnapshotInterface;

    public function toSuccess(): void;

    public function toFail(): void;

    public function toPending(): void;

    public function isFinished(): bool;
}
