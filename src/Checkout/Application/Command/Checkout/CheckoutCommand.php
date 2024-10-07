<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Checkout;

use Checkout\Application\Dto\Checkout\CustomerInterface;
use Common\Application\Dto\ApiClient\CredentialsInterface;
use PaymentOp\Core\Domain\Api\MoneyInterface;

class CheckoutCommand implements CheckoutCommandInterface
{
    public function __construct(
        private readonly string $txid,
        private readonly string $orderId,
        private readonly MoneyInterface $money,
        private readonly CustomerInterface $customer,
        private readonly array $card,
        private readonly array $paymentMethod,
        private readonly string $resultUrl,
        private readonly CredentialsInterface $credentials,
    ) {}

    public function getTxid(): string
    {
        return $this->txid;
    }

    public function getOrderId(): string
    {
        return $this->orderId;
    }

    public function getMoney(): MoneyInterface
    {
        return $this->money;
    }

    public function getCustomer(): CustomerInterface
    {
        return $this->customer;
    }

    public function getCard(): array
    {
        return $this->card;
    }

    public function getPaymentMethod(): array
    {
        return $this->paymentMethod;
    }

    public function getResultUrl(): string
    {
        return $this->resultUrl;
    }

    public function getCredentials(): CredentialsInterface
    {
        return $this->credentials;
    }
}
