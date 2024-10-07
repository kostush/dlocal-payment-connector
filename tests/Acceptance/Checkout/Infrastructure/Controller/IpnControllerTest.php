<?php

declare(strict_types=1);

namespace Tests\Acceptance\Checkout\Infrastructure\Controller;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Common\Infrastructure\{
    Factory\ProviderClientFactory,
    Services\ProviderClient};
use ConnectorCore\Domain\Api\Ipn\IpnInterface;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use ConnectorCore\Tests\Util\Json;
use PaymentOp\Core\Application\Factory\Identifier\IntIdentifierFactory;
use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;
use Tests\Util\EngineClientStub;

class IpnControllerTest extends BaseAcceptanceTestCase
{
    private string $amount = '10000';

    private array $headers = [
        'CONTENT_TYPE' => 'application/json',
        'X-LOGIN' => 'x-login',
        'SecretKey' => 'secretKey',
        'X-Date' => 'x-date',
        'Autorisation' => 'auth',
    ];
    private int $entityId = 1;
    private $ipnRepository;
    private $intIdentifierFactory;

    protected function setUp(): void
    {
        parent::setUp();
        EngineClientStub::clearRequests();
        $this->insertRecord('checkout_transaction', [
            'id' => $this->entityId,
            'txid' => "'e27b42ae-664b-43b1-a56d-6dfb6d2057fe'",
            'pid' => "'D-4-be8eda8c-5fe7-49dd-8058-4ddaac00611b'",
            'data' => "'" . json_encode([
                'currency' => 'USD',
                'amount' => 100,
            ]) . "'",
            'status' => "'" . TransactionStatusBag::ENGINE_STATUS_PENDING . "'",
            'created_at' => time(),
        ]);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
    }

    public function testSuccessIpn(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $providerRequestData = $this->getProviderIpnRequestData($status);

        $this->client->request('POST', '/ipn', [], [], $this->headers, json_encode($providerRequestData));
        $connectorResponse = Json::parse($this->client->getResponse()->getContent());

        $expectedConnectorResponse = [
            'data' => [],
            'errors' => [],
        ];
        self::assertEquals($expectedConnectorResponse, $connectorResponse);

        $expectedEngineRequests = [
            'getTransactionInfo' => [
                $providerRequestData['order_id'],
            ],
        ];
        self::assertEquals($expectedEngineRequests, EngineClientStub::getRequests());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $ipnAfterRequest->getData()['status']);
    }

    public function testRejectedIpn(): void
    {
        $status = 'REJECTED';
        $this->setProviderStub($status);
        $providerRequestData = $this->getProviderIpnRequestData($status);

        $this->client->request('POST', '/ipn', [], [], $this->headers, json_encode($providerRequestData));
        $connectorResponse = Json::parse($this->client->getResponse()->getContent());


        $expectedConnectorResponse = [
            'data' => [],
            'errors' => [],
        ];
        self::assertEquals($expectedConnectorResponse, $connectorResponse);

        $expectedEngineRequests = [
            'getTransactionInfo' => [
                $providerRequestData['order_id'],
            ],
        ];
        self::assertEquals($expectedEngineRequests, EngineClientStub::getRequests());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $ipnAfterRequest->getData()['status']);
    }

    public function testCancelledIpn(): void
    {
        $status = 'CANCELLED';
        $this->setProviderStub($status);
        $providerRequestData = $this->getProviderIpnRequestData($status);

        $this->client->request('POST', '/ipn', [], [], $this->headers, json_encode($providerRequestData));
        $connectorResponse = Json::parse($this->client->getResponse()->getContent());


        $expectedConnectorResponse = [
            'data' => [],
            'errors' => [],
        ];
        self::assertEquals($expectedConnectorResponse, $connectorResponse);

        $expectedEngineRequests = [
            'getTransactionInfo' => [
                $providerRequestData['order_id'],
            ],
        ];
        self::assertEquals($expectedEngineRequests, EngineClientStub::getRequests());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $ipnAfterRequest->getData()['status']);
    }

    public function testIpnNotFinalStatus(): void
    {
        $status = 'NOT_FINAL_OR_UNPROCESSABLE_STATUS';
        $this->setProviderStub($status);
        $providerRequestData = $this->getProviderIpnRequestData($status);

        $this->client->request('POST', '/ipn', [], [], $this->headers, json_encode($providerRequestData));
        $connectorResponse = Json::parse($this->client->getResponse()->getContent());


        $expectedConnectorResponse = [
            'data' => [],
            'errors' => [],
        ];
        self::assertEquals($expectedConnectorResponse, $connectorResponse);

        $expectedEngineRequests = [
            'getTransactionInfo' => [
                $providerRequestData['order_id'],
            ],
        ];
        self::assertEquals($expectedEngineRequests, EngineClientStub::getRequests());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertNull($ipnAfterRequest);
    }

    public function testDeclineInvalidIpnRequest(): void
    {
        $providerRequestData = [];
        $this->client->request('POST', '/ipn', [], [], $this->headers, json_encode($providerRequestData));

        $connectorResponse = Json::parse($this->client->getResponse()->getContent());
        $expectedResponse = [
            'data' => [],
            'errors' => [
                [
                    'message' => 'id: This value should not be blank.',
                    'code' => 'id',
                    'meta' => [],
                ],
                [
                    'message' => 'orderId: This value should not be blank.',
                    'code' => 'orderId',
                    'meta' => [],
                ],
            ],
        ];
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertEquals($expectedResponse, $connectorResponse);
    }

    private function getProviderIpnRequestData($status = 'PAID')
    {
        return json_decode(
            '{
                "id": "D-4-be8eda8c-5fe7-49dd-8058-4ddaac00611b",
                "amount": 72.00,
                "status": "' . $status . '",
                "status_detail": "The payment was paid.",
                "status_code": "200",
                "currency": "USD",
                "country": "AR",
                "payment_method_id": "RP",
                "payment_method_type": "TICKET",
                "payment_method_flow": "REDIRECT",
                "payer": {
                    "name": "Nino Deicas",
                    "user_reference": "US-jmh3gb4kj5h34",
                    "email": "buyer@gmail.com"
                },
                "order_id": "e27b42ae-664b-43b1-a56d-6dfb6d2057fe",
                "notification_url": "http://www.merchant.com/notifications",
                "created_date": "2019-06-26T15:17:31.000+0000"
            }',
            true,
        );
    }

    private function getProviderResponseData($status = 'PAID')
    {
        return json_decode(
            '{
                      "id": "D-4-16112abb-b2c6-4799-86db-497c6bd321ac",
                      "amount": 120,
                      "currency": "USD",
                      "payment_method_id": "RP",
                      "payment_method_type": "TICKET",
                      "payment_method_flow": "REDIRECT",
                      "country": "BR",
                      "created_date": "2018-07-012T21:42:27.000+0000",
                      "approved_date": "2018-07-012T21:42:28.000+0000",
                      "status": "' . $status . '",
                      "status_detail": "The payment was ' . strtolower($status) . '",
                      "status_code": "600",
                      "order_id": "e27b42ae-664b-43b1-a56d-6dfb6d2057fe",
                      "notification_url": "http://merchant.com/notifications",
                      "refunds": []
                    }',
            true,
        );
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);
        $providerClientStub->method('getInvoice')->willReturn(
            $this->getProviderResponseData($status),
        );
        $this->getContainer()->set(ProviderClient::class, $providerClientStub);
        $providerClientFactoryStub = $this->createStub(ProviderClientFactory::class);
        $providerClientFactoryStub->method('createClient')->willReturn($providerClientStub);
        $this->getContainer()->set(ProviderClientFactory::class, $providerClientFactoryStub);
    }
}
