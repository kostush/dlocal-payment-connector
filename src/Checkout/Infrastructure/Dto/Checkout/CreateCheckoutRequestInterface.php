<?php

declare(strict_types=1);

namespace Checkout\Infrastructure\Dto\Checkout;

interface CreateCheckoutRequestInterface
{
    public function getTxid(): mixed;

    public function getOrder(): mixed;

    public function getMerchant(): mixed;

    public function getCustomer(): mixed;

    public function getResultUrl(): mixed;

    public function getFailUrl(): mixed;

    public function getCheckStatusUrl(): mixed;

    public function getCard(): mixed;

    public function getPaymentMethod(): mixed;

    public function getShopConfig(): mixed;

    public function getSuccessRedirectUrl(): mixed;

    public function getFailRedirectUrl(): mixed;
}
