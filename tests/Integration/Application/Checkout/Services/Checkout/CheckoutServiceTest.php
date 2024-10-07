<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\Checkout;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactory;
use Checkout\Domain\Api\Checkout\CheckoutTransactionInterface;
use Checkout\Infrastructure\Repository\Checkout\ORMCheckoutTransactionRepository;
use Common\Infrastructure\Exception\ProviderClientException;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use Common\Infrastructure\{
    Factory\ProviderClientFactory,
    Services\ProviderClient,
};
use PaymentOp\Core\Application\Factory\Identifier\{IntIdentifierFactory,StringIdentifierFactory};
use PaymentOp\Core\Application\Factory\Money\MoneyFactory;
use Tests\Integration\BaseIntegrationTestCase;

class CheckoutServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('CheckoutServiceAlias');
        $this->factory = static::getContainer()->get('CheckoutCommandFactoryAlias');
        $this->repository = $this->getContainer()->get(ORMCheckoutTransactionRepository::class);
        $this->moneyactory = $this->getContainer()->get(MoneyFactory::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(CheckoutTransactionFactory::class);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
        $this->entityId = 1;
    }

    public function testCreateCheckoutPending(): void
    {
        $status = 'PENDING';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $id = $this->stringIdentifierFactory->create($requestData['txid']);
        $checkoutTransactionBeforTest = $this->repository->findByPid($id);
        self::assertNull($checkoutTransactionBeforTest);

        $command = $this->factory->create(
            [
                'txid' => $requestData['txid'],
                'order' => $requestData['order'],
                'customer' => $requestData['customer'],
                'card' => $requestData['card'],
                'successRedirectUrl' => $requestData['successRedirectUrl'],
                'resultUrl' => $requestData['resultUrl'],
                'paymentMethod' => $requestData['payment_method'],
                'shopConfig' => $requestData['shopConfig'],
            ],
        );
        $response = $this->target->create($command);
        self::assertEquals($providerResponseData['id'], $response->getPid());

        $checkoutTransactionAfterTest = $this->repository->findByTxid($id);
        self::assertNull($checkoutTransactionBeforTest);
        self::assertInstanceOf(CheckoutTransactionInterface::class, $checkoutTransactionAfterTest);
        self::assertEquals(
            TransactionStatusBag::ENGINE_STATUS_PENDING,
            $checkoutTransactionAfterTest->makeSnapshot()->getStatus()->getValue(),
        );
        self::assertEquals('REDIRECT_GET', $response->getType());
        self::assertEquals($providerResponseData['id'], $response->getPid());
    }

    public function testCreateCheckoutError(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $id = $this->stringIdentifierFactory->create($requestData['txid']);
        $checkoutTransactionBeforTest = $this->repository->findByPid($id);
        self::assertNull($checkoutTransactionBeforTest);

        $command = $this->factory->create(
            [
                'txid' => $requestData['txid'],
                'order' => $requestData['order'],
                'customer' => $requestData['customer'],
                'card' => $requestData['card'],
                'successRedirectUrl' => $requestData['successRedirectUrl'],
                'resultUrl' => $requestData['resultUrl'],
                'paymentMethod' => $requestData['payment_method'],
                'shopConfig' => $requestData['shopConfig'],
            ],
        );
        self::expectException(ProviderClientException::class);
        self::expectExceptionMessage('Method not available');
        $response = $this->target->create($command);
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);

        if ($status !== 'error') {
            $providerClientStub->method('createInvoice')->willReturn(
                $this->getProviderResponseData($status),
            );
        } else {
            $providerClientStub->method('createInvoice')->willThrowException(
                new ProviderClientException(
                    'Method not available',
                    '5010',
                    422,
                ),
            );
        }
        $this->getContainer()->set(ProviderClient::class, $providerClientStub);
        $providerClientFactoryStub = $this->createStub(ProviderClientFactory::class);
        $providerClientFactoryStub->method('createClient')->willReturn($providerClientStub);
        $this->getContainer()->set(ProviderClientFactory::class, $providerClientFactoryStub);
    }

    private function getProviderResponseData(string $status)
    {
        return json_decode(
            '{
                  "id": "R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864eb",
                  "payment_method_flow": "REDIRECT",
                  "status": "' . $status . '",
                  "status_detail": "The payment is pending.",
                  "status_code": "100"
                }',
            true,
        );
    }

    private function getShopConfig()
    {
        return [
            'API_SECRET_KEY' => '***secret_key****',
            'API_LOGIN' => '24843',
            'API_TRANS_KEY' => 'api-trans-key',
            'finalCurrencies' => [
                'USD',
            ],
        ];
    }

    private function getRequestData()
    {
        return [
            'txid' => 'a9a8cdd0-2587-4b14-8ba4-b1e1c92ea9c6',
            'order' => [
                'id' => '30853435485',
                'amount' => 72.01,
                'currency' => 'USD',
            ],
            'customer' => [
                'name' => 'Agodio',
                'document' => '123-321-123',
                'email' => 'agodio@gmail.com',
                'phone' => '+2253942311971',
            ],
            'payment_method' => [
                'name' => 'paydouk_dlocal_ewallet_pix_via_qr_code_brazil_paydo_wallet',
                'config' => [
                    'fields' => [
                        [
                            'name' => 'email',
                            'type' => 'email',
                            'required' => true,
                        ],
                        [
                            'name' => 'name',
                            'type' => 'text',
                            'required' => true,
                        ],
                    ],
                    'metaType' => 'ewallet',
                    'paymentSystem' => 1,
                    'finalCurrencies' => [
                        'EUR',
                    ],
                    'payment_method_id' => 'PQ',
                ],
                'countries' => [
                    'CA',
                ],
            ],
            'merchant' => [
                'id' => 937516,
                'site' => 'http://empty',
            ],
            'card' => [],

            'resultUrl' => 'https://example.com/result',
            'failUrl' => 'https://example.com/fail',
            'checkStatusUrl' => 'https://example.com/check',
            'successRedirectUrl' => 'https://checkout.paydo.com/v1/checkout/redirect/8c113124-a04f-40c0-9585-ef97007fd350/success',
            'failRedirectUrl' => 'https://checkout.paydo.com/v1/checkout/redirect/8c113124-a04f-40c0-9585-ef97007fd350/fail',
            'shopConfig' => $this->getShopConfig(),
        ];
    }
}
