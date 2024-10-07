<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Refund;

use ConnectorCore\Infrastructure\Dto\Checkout\CreateRefundRequestInterface as BaseCreateRefundRequestInterface;

interface CreateRefundRequestInterface extends BaseCreateRefundRequestInterface
{
    public function getType(): mixed;
}
