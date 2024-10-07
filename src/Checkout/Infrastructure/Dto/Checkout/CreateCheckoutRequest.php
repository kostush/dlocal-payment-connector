<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Checkout;

class CreateCheckoutRequest implements CreateCheckoutRequestInterface
{
    public function __construct(
        private readonly mixed $txid,
        private readonly mixed $order,
        private readonly mixed $merchant,
        private readonly mixed $customer,
        private readonly mixed $resultUrl,
        private readonly mixed $failUrl,
        private readonly mixed $checkStatusUrl,
        private readonly mixed $card,
        private readonly mixed $paymentMethod,
        private readonly mixed $shopConfig,
        private readonly mixed $successRedirectUrl,
        private readonly mixed $failRedirectUrl,
    ) {}

    public function getTxid(): mixed
    {
        return $this->txid;
    }

    public function getOrder(): mixed
    {
        return $this->order;
    }

    public function getMerchant(): mixed
    {
        return $this->merchant;
    }

    public function getCustomer(): mixed
    {
        return $this->customer;
    }

    public function getResultUrl(): mixed
    {
        return $this->resultUrl;
    }

    public function getFailUrl(): mixed
    {
        return $this->failUrl;
    }

    public function getCheckStatusUrl(): mixed
    {
        return $this->checkStatusUrl;
    }

    public function getCard(): mixed
    {
        return $this->card;
    }

    public function getPaymentMethod(): mixed
    {
        return $this->paymentMethod;
    }

    public function getShopConfig(): mixed
    {
        return $this->shopConfig;
    }

    public function getSuccessRedirectUrl(): mixed
    {
        return $this->successRedirectUrl;
    }

    public function getFailRedirectUrl(): mixed
    {
        return $this->failRedirectUrl;
    }
}
