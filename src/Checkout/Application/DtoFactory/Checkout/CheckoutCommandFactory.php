<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Checkout;

use Checkout\Application\Command\Checkout\{
    CheckoutCommand,
    CheckoutCommandInterface,};
use Common\Application\DtoFactory\ApiClient\CredentialsFactoryInterface;
use PaymentOp\Core\Application\DtoFactory\ExceptionTrait;
use PaymentOp\Core\Application\Factory\Money\MoneyFactoryInterface;

class CheckoutCommandFactory implements CheckoutCommandFactoryInterface
{
    use ExceptionTrait;

    public function __construct(
        private readonly MoneyFactoryInterface $moneyFactory,
        private readonly CredentialsFactoryInterface $credentialsFactory,
        private readonly CustomerFactoryInterface $customerFactory,
    ) {}

    public function create(array $arguments): CheckoutCommandInterface
    {
        $order = $arguments['order']
            ?? throw $this->getInvalidArgumentException([], 'order');
        $orderId = $order['id']
            ?? throw $this->getInvalidArgumentException($order, 'order.id');
        $amount = $order['amount']
            ?? throw $this->getInvalidArgumentException($order, 'order.amount');
        $currency = $order['currency']
            ?? throw $this->getInvalidArgumentException($order, 'order.currency');

        $customer = $arguments['customer']
            ?? throw $this->getInvalidArgumentException([], 'customer');
        $customerEmail = $customer['email']
            ?? throw $this->getInvalidArgumentException($customer, 'customer.email');
        $customerName = $customer['name']
            ?? throw $this->getInvalidArgumentException($customer, 'customer.name');
        $customerDocument = $customer['document']
            ?? throw $this->getInvalidArgumentException($customer, 'customer.document');
        $customerPhone = $customer['phone'] ?? '';
        $customerAddressCity = $customer['address_city'] ?? '';
        $customerAddressStreet = $customer['address_street'] ?? '';
        $customerAddressNumber = $customer['address_number'] ?? '';

        $card = $arguments['card'] ?? [];
        $resultUrl = $arguments['successRedirectUrl']
            ?? $arguments['resultUrl']
            ?? throw $this->getInvalidArgumentException(
                ['Request'],
                'successRedirectUrl or resultUrl',
            );
        $paymentMethod = $arguments['paymentMethod']
            ?? throw $this->getInvalidArgumentException([], 'paymentMethod');
        $paymentMethod['name']
            ?? throw $this->getInvalidArgumentException($paymentMethod, 'paymentMethod.name');
        $paymentMethod['config']
            ?? throw $this->getInvalidArgumentException($paymentMethod, 'paymentMethod.config');
        $paymentMethod['countries']
            ?? throw $this->getInvalidArgumentException($paymentMethod, 'paymentMethod.countries');


        $shopConfig = $arguments['shopConfig'] ?? throw $this->getInvalidArgumentException([], 'ShopConfig');
        $apiLogin = $shopConfig['API_LOGIN'] ?? throw $this->getInvalidArgumentException([], 'API_LOGIN');
        $apiTransKey = $shopConfig['API_TRANS_KEY'] ?? throw $this->getInvalidArgumentException([], 'API_TRANS_KEY');
        $apiSecretKey = $shopConfig['API_SECRET_KEY'] ?? throw $this->getInvalidArgumentException([], 'API_SECRET_KEY');

        return new CheckoutCommand(
            $arguments['txid'],
            $orderId,
            $this->moneyFactory->create((float) $amount, $currency),
            $this->customerFactory->create(
                $customerEmail,
                $customerName,
                $customerDocument,
                $customerPhone,
                $customerAddressCity,
                $customerAddressStreet,
                $customerAddressNumber,
            ),
            $card,
            $paymentMethod,
            $resultUrl,
            $this->credentialsFactory->create(
                $apiLogin,
                $apiTransKey,
                $apiSecretKey,
            ),
        );
    }
}
