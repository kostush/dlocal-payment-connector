<?php

declare(strict_types=1);

namespace Checkout\Application\Services\Refund;

use Checkout\Application\Command\Refund\CreateRefundCommandInterface;
use ConnectorCore\Application\Dto\Checkout\RefundResponseStructureInterface;

interface RefundServiceInterface
{
    public function create(CreateRefundCommandInterface $command): RefundResponseStructureInterface;
}
