<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\Refund;

use Checkout\Application\Factory\Refund\RefundTransactionFactory;
use Checkout\Domain\Api\Refund\RefundTransactionInterface;
use Checkout\Infrastructure\Repository\Refund\ORMRefundTransactionRepository;
use Common\Infrastructure\Exception\ProviderClientException;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use Common\Infrastructure\{
    Factory\ProviderClientFactory,
    Services\ProviderClient,
};
use PaymentOp\Core\Application\Factory\Identifier\{IntIdentifierFactory,StringIdentifierFactory};
use Tests\Integration\BaseIntegrationTestCase;

class RefundServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('RefundServiceAlias');
        $this->factory = static::getContainer()->get('CreateRefundCommandFactoryAlias');
        $this->repository = $this->getContainer()->get(ORMRefundTransactionRepository::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(RefundTransactionFactory::class);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
        $this->entityId = 1;
    }

    public function testCreateSuccess(): void
    {
        $status = 'SUCCESS';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $id = $this->stringIdentifierFactory->create($requestData['refundId']);
        $refundTransactionBeforTest = $this->repository->findByRefundId($id);

        $command = $this->factory->create(
            [
                'invoiceId' =>  $providerResponseData['payment_id'],
                'srcTxid' =>  $requestData['srcTxid'],
                'refundId' =>  $requestData['refundId'],
                'shopConfig' => $this->getShopConfig(),
                'amount' => $providerResponseData['amount'],
                'currency' => $providerResponseData['currency'],
            ],
        );
        $response = $this->target->create($command);
        self::assertEquals($providerResponseData['id'], $response->getPid());

        $refundTransactionAfterTest = $this->repository->findByRefundId($id);
        self::assertNull($refundTransactionBeforTest);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());
    }

    public function testCreatePending(): void
    {
        $status = 'PENDING';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $id = $this->stringIdentifierFactory->create($requestData['refundId']);
        $refundTransactionBeforTest = $this->repository->findByRefundId($id);

        $command = $this->factory->create(
            [
                'invoiceId' =>  $providerResponseData['payment_id'],
                'srcTxid' =>  $requestData['srcTxid'],
                'refundId' =>  $requestData['refundId'],
                'shopConfig' => $this->getShopConfig(),
                'amount' => $providerResponseData['amount'],
                'currency' => $providerResponseData['currency'],
            ],
        );
        $response = $this->target->create($command);
        self::assertEquals($providerResponseData['id'], $response->getPid());

        $refundTransactionAfterTest = $this->repository->findByRefundId($id);
        self::assertNull($refundTransactionBeforTest);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('pending', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());
    }

    public function testCreateFailedDuoToProviderNotFoundPayment(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $id = $this->stringIdentifierFactory->create($requestData['refundId']);
        $refundTransactionBeforTest = $this->repository->findByRefundId($id);
        self::assertNull($refundTransactionBeforTest);


        self::expectException(ProviderClientException::class);
        self::expectExceptionMessage('Payment not found');

        $command = $this->factory->create(
            [
                'invoiceId' =>  $providerResponseData['payment_id'],
                'srcTxid' =>  $requestData['srcTxid'],
                'refundId' =>  $requestData['refundId'],
                'shopConfig' => $this->getShopConfig(),
                'amount' => $providerResponseData['amount'],
                'currency' => $providerResponseData['currency'],
            ],
        );
        $response = $this->target->create($command);
        self::assertEquals($providerResponseData['id'], $response->getPid());

        $refundTransactionAfterTest = $this->repository->findByRefundId($id);
        self::assertNull($refundTransactionBeforTest);
        self::assertNull($refundTransactionAfterTest);
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);

        if ($status !== 'error') {
            $providerClientStub->method('createRefund')->willReturn(
                $this->getProviderResponseData($status),
            );
        } else {
            $providerClientStub->method('createRefund')->willThrowException(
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
                  "id": "REF-628687-8fa6acb5-51ee-47ac-bf9e-87e0393b0ed8",
                  "payment_id": "R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe",
                  "status": "' . $status . '",
                  "currency": "BRL",
                  "created_date": "2024-09-20T12:22:39.069+0000",
                  "amount": 2.91,
                  "description": "Refund #new3_refund-engine-id-8793-4023-b14a-9ffc591a6f32",
                  "status_code": 100,
                  "status_detail": "The refund is pending.",
                  "notification_url": "http://__/dlocal/refund-ipn",
                  "amount_refunded": 0,
                  "id_payment": "R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe"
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
        return json_decode(
            '{
                "invoiceId": "R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe",
                "srcTxid": "10113124-a04f-40c0-9585-ef97007fd370",
                "refundId": "new3_refund-engine-id-8793-4023-b14a-9ffc591a6f32",
                "shopConfig": {
                    "API_SECRET_KEY": "dummy_secret",
                    "API_LOGIN": "login",
                    "API_TRANS_KEY": "trans",
                    "finalCurrencies": [
                        "USD"
                    ]
                },
                "amount":"1",
                "currency": "USD",
                "type" : "2",
                "resultUrl": "https://account.paydo.com/en;wt=ewallet;walletId=1121974/top-up/status/success",
                "failUrl": "https://account.paydo.com/en;wt=ewallet;walletId=1121974/top-up/status/fail",
                "checkStatusUrl": "https://account.paydo.com/en;wt=ewallet;walletId=1121974/inside-checkout/process/check-invoice-status/0060dcfa-1fc7-40bc-9aa6-b3c59aace775",
                "merchant": {
                    "id": 916948,
                    "site": "http://empty/",
                    "mcc": null
                },
                "successRedirectUrl": "https://checkout.paydo.com/v1/checkout/redirect/01d4250b-8793-4023-b14a-9ffc591a6f31/success",
                "failRedirectUrl": "https://checkout.paydo.com/v1/checkout/redirect/01d4250b-8793-4023-b14a-9ffc591a6f31/fail"
            }',
            true,
        );
    }
}
