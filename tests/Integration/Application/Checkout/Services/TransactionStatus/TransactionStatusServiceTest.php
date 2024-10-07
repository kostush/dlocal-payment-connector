<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\TransactionStatus;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Dto\TransactionStatus\TransactionStatusResponseStructureInterface;
use Common\Infrastructure\Exception\ProviderClientException;
use Common\Infrastructure\{
    Factory\ProviderClientFactory,
    Services\ProviderClient,
};
use Tests\Integration\BaseIntegrationTestCase;

class TransactionStatusServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('TransactionStatusServiceAlias');
        $this->factory = static::getContainer()->get('TransactionStatusQueryFactoryAlias');
    }

    public function testGetStatusSuccess(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $query = $this->factory->create(
            [
                'pid' => $providerResponseData['id'],
                'shopConfig' => $this->getShopConfig(),
            ],
        );

        $response = $this->target->getStatus($query);
        self::assertInstanceOf(TransactionStatusResponseStructureInterface::class, $response);
        self::assertEquals($providerResponseData['id'], $response->getPid());
        self::assertEquals(
            TransactionStatusBag::ENGINE_STATUS_SUCCESS,
            $response->getTransactionStatus(),
        );
        self::assertEquals($providerResponseData, $response->getTransactionData());
        self::assertEquals($providerResponseData['amount'], $response->getAmount());
        self::assertEquals($providerResponseData['currency'], $response->getCurrency());
    }

    public function testGetStatusWithIncorrectProviderStatusWillReturnPending(): void
    {
        $status = 'Incorrect_stataus';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $query = $this->factory->create(
            [
                'pid' => $providerResponseData['id'],
                'shopConfig' => $this->getShopConfig(),
            ],
        );

        $response = $this->target->getStatus($query);
        self::assertInstanceOf(TransactionStatusResponseStructureInterface::class, $response);
        self::assertEquals($providerResponseData['id'], $response->getPid());
        self::assertEquals(
            TransactionStatusBag::ENGINE_STATUS_PENDING,
            $response->getTransactionStatus(),
        );
        self::assertEquals($providerResponseData, $response->getTransactionData());
        self::assertEquals($providerResponseData['amount'], $response->getAmount());
        self::assertEquals($providerResponseData['currency'], $response->getCurrency());
    }

    public function testGetStatusFailedWhenRecieveProviderPaymentNotFoundError(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        self::expectException(ProviderClientException::class);
        self::expectExceptionMessage('Payment not found');
        $providerResponseData = $this->getProviderResponseData($status);
        $query = $this->factory->create(
            [
                'pid' => $providerResponseData['id'],
                'shopConfig' => $this->getShopConfig(),
            ],
        );

        $this->target->getStatus($query);
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);

        if ($status !== 'error') {
            $providerClientStub->method('getInvoice')->willReturn(
                $this->getProviderResponseData($status),
            );
        } else {
            $providerClientStub->method('getInvoice')->willThrowException(
                new ProviderClientException('Payment not found', '4000', 422),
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
               "id":"R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe",
               "amount":3.2,
               "currency":"USD",
               "payment_method_id":"PQ",
               "payment_method_type":"TICKET",
               "payment_method_flow":"REDIRECT",
               "country":"BR",
               "created_date":"2024-09-17T18:11:12.000+0000",
               "approved_date":"2024-09-17T18:11:30.000+0000",
               "expiration_date":"2024-09-24T02:59:00.000+0000",
               "status":"' . $status . '",
               "status_detail":"The payment was paid.",
               "status_code":"200",
               "order_id":"10113124-a04f-40c0-9585-ef97007fd369",
               "description":"Order #1470884",
               "notification_url":"http://__/dlocal/ipn",
               "callback_url":"https://checkout.paydo.com/v1/checkout/redirect/8c113124-a04f-40c0-9585-ef97007fd350/success",
               "redirect_url":"https://sandbox.dlocal.com/gmf-apm/payments/M-fb53d200-57ce-4afc-a221-7bb7235429c8"}',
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
}
