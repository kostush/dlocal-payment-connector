<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Checkout;

use Checkout\Application\Dto\Checkout\CustomerInterface;
use Common\Application\Dto\ApiClient\CredentialsInterface;
use PaymentOp\Core\Application\Dto\DtoInterface;
use PaymentOp\Core\Domain\Api\MoneyInterface;

interface CheckoutCommandInterface extends DtoInterface
{
    public function getTxid(): string;

    public function getOrderId(): string;

    public function getMoney(): MoneyInterface;

    public function getCustomer(): CustomerInterface;

    public function getCard(): array;

    public function getPaymentMethod(): array;

    public function getResultUrl(): string;

    public function getCredentials(): CredentialsInterface;
}
