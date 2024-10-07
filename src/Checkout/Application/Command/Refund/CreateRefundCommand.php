<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Refund;

use Common\Application\Dto\ApiClient\CredentialsInterface;
use PaymentOp\Core\Domain\Api\MoneyInterface;

class CreateRefundCommand implements CreateRefundCommandInterface
{
    public function __construct(
        private readonly string $srcTxid,
        private readonly string $invoiceId,
        private readonly string $refundId,
        private readonly MoneyInterface $money,
        private readonly CredentialsInterface $credentials,
        private readonly string $type,
    ) {}

    public function getSrcTxid(): string
    {
        return $this->srcTxid;
    }

    public function getInvoiceId(): string
    {
        return $this->invoiceId;
    }

    public function getRefundId(): string
    {
        return $this->refundId;
    }

    public function getMoney(): MoneyInterface
    {
        return $this->money;
    }

    public function getCredentials(): CredentialsInterface
    {
        return $this->credentials;
    }

    public function getType(): string
    {
        return $this->type;
    }
}
