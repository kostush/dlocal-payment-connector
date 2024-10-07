<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\DtoFactory\Refund;

use Checkout\Infrastructure\Dto\Refund\{
    CreateRefundRequest,
    CreateRefundRequestInterface,};
use ConnectorCore\Infrastructure\DtoFactory\Checkout\CreateRefundRequestFactory as BaseCreateRefundRequestFactory;

class CreateRefundRequestFactory extends BaseCreateRefundRequestFactory
{
    public function create(array $arguments): CreateRefundRequestInterface
    {
        return new CreateRefundRequest(
            $arguments['srcTxid'] ?? null,
            $arguments['invoiceId'] ?? null,
            $arguments['refundId'] ?? null,
            $arguments['amount'] ?? null,
            $arguments['currency'] ?? null,
            $arguments['shopConfig'] ?? null,
            $arguments['type'] ?? null,
        );
    }
}
