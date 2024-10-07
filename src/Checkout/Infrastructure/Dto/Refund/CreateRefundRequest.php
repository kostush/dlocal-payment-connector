<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Refund;

class CreateRefundRequest implements CreateRefundRequestInterface
{
    public function __construct(
        private readonly mixed $srcTxid,
        private readonly mixed $invoiceId,
        private readonly mixed $refundId,
        private readonly mixed $amount,
        private readonly mixed $currency,
        private readonly mixed $shopConfig,
        private readonly mixed $type,
    ) {}

    public function getSrcTxid(): mixed
    {
        return $this->srcTxid;
    }

    public function getInvoiceId(): mixed
    {
        return $this->invoiceId;
    }

    public function getRefundId(): mixed
    {
        return $this->refundId;
    }

    public function getAmount(): mixed
    {
        return $this->amount;
    }

    public function getCurrency(): mixed
    {
        return $this->currency;
    }

    public function getShopConfig(): mixed
    {
        return $this->shopConfig;
    }

    public function getType(): mixed
    {
        return $this->type;
    }
}
