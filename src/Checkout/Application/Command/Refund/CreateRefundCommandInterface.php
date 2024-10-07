<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Refund;

use Common\Application\Dto\ApiClient\CredentialsInterface;
use PaymentOp\Core\Domain\Api\MoneyInterface;

interface CreateRefundCommandInterface
{
    public function getSrcTxid(): string;

    public function getInvoiceId(): string;

    public function getRefundId(): string;

    public function getMoney(): MoneyInterface;

    public function getCredentials(): CredentialsInterface;

    public function getType(): string;
}
