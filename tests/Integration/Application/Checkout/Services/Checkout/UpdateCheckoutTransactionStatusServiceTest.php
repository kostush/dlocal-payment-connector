<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\Checkout;

use Checkout\Application\ConstantBag\{CoreIpn,TransactionStatusBag};
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactory;
use Checkout\Domain\Api\Checkout\CheckoutTransactionInterface;
use Checkout\Infrastructure\Repository\Checkout\ORMCheckoutTransactionRepository;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactory
};
use Common\Infrastructure\Services\ProviderClient;
use ConnectorCore\Domain\Api\Ipn\IpnInterface;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use PaymentOp\Core\Application\Factory\Identifier\{IntIdentifierFactory,StringIdentifierFactory};
use Tests\Integration\BaseIntegrationTestCase;

class UpdateCheckoutTransactionStatusServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('UpdateCheckoutTransactionServiceAlias');
        $this->factory = static::getContainer()->get('UpdateCheckoutTransactionCommandFactoryAlias');
        $this->repository = $this->getContainer()->get(ORMCheckoutTransactionRepository::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(CheckoutTransactionFactory::class);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
        $this->entityId = 1;
        $this->txid = '10113124-a04f-40c0-9585-ef97007fd370';
        $this->pid = 'R-628687-1ac46ffb-7007-4ef8-ad3f-147e0c883467';
        $this->insertRecord('checkout_transaction', [
            'id' => '1',
            'txid' => "'$this->txid '",
            'pid' => "'" . $this->pid . "'",
            'status' => "'" . TransactionStatusBag::ENGINE_STATUS_PENDING . "'",
            'data' => [
                'txid' => $this->txid,
                'pid' => $this->pid,
                'amount' => 3,
                'currency' => 'USD',
            ],
            'created_at' => time(),
        ]);
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenPaidStatusRecieved(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'orderId' => $requestData['order_id'],
                'id' => $requestData['id'],
            ],
        );

        $this->target->update($command);

        $checkoutTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(CheckoutTransactionInterface::class, $checkoutTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $checkoutTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $checkoutTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('checkout', $ipnAfterRequest->getType());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $ipnAfterRequest->getData()['status']);
        self::assertEquals(getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_IPN_URL, $ipnAfterRequest->getUrl());
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenRejectedStatusRecieved(): void
    {
        $status = 'REJECTED';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'orderId' => $requestData['order_id'],
                'id' => $requestData['id'],
            ],
        );

        $this->target->update($command);

        $checkoutTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(CheckoutTransactionInterface::class, $checkoutTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $checkoutTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('fail', $checkoutTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('checkout', $ipnAfterRequest->getType());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $ipnAfterRequest->getData()['status']);
        self::assertEquals(getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_IPN_URL, $ipnAfterRequest->getUrl());
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenCancelledStatusRecieved(): void
    {
        $status = 'CANCELLED';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'orderId' => $requestData['order_id'],
                'id' => $requestData['id'],
            ],
        );

        $this->target->update($command);

        $checkoutTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(CheckoutTransactionInterface::class, $checkoutTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $checkoutTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('fail', $checkoutTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('checkout', $ipnAfterRequest->getType());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $ipnAfterRequest->getData()['status']);
        self::assertEquals(getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_IPN_URL, $ipnAfterRequest->getUrl());
    }

    public function testShouldNotUpdateExistingTransactionAndDidNotCreateIpnWhenExceptionRecieved(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $requestData = $this->getRequestData();
        $command = $this->factory->create(
            [
                'orderId' => $requestData['order_id'],
                'id' => $requestData['id'],
            ],
        );

        self::expectException(ProviderClientException::class);
        self::expectExceptionMessage('Payment not found');
        $this->target->update($command);
    }

    public function testShouldCreateTransactionWhenItMissingAndUpdateAndCreateIpnWhenPaidStatusRecieved(): void
    {
        $this->prepareTables($this->entityManager);
        $status = 'PAID';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'orderId' => $requestData['order_id'],
                'id' => $requestData['id'],
            ],
        );
        $checkoutTransactionBeforeTest = $this->repository->findByPid($pid);

        $this->target->update($command);

        $checkoutTransactionAfterTest = $this->repository->findByPid($pid);
        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));

        self::assertNull($checkoutTransactionBeforeTest);
        self::assertInstanceOf(CheckoutTransactionInterface::class, $checkoutTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $checkoutTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $checkoutTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('checkout', $ipnAfterRequest->getType());
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $ipnAfterRequest->getData()['status']);
        self::assertEquals(getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_IPN_URL, $ipnAfterRequest->getUrl());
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
                  "id": "' . $this->pid . '",
                  "amount":3.0,
                  "currency":"USD",
                  "payment_method_id":"PQ",
                  "payment_method_type":"TICKET",
                  "payment_method_flow":"REDIRECT",
                  "country":"BR",
                  "created_date":"2024-09-23T16:03:51.000+0000",
                  "status": "' . $status . '",
                  "status_detail":"The payment is pending." ,
                  "status_code":"100",
                  "order_id": "' . $this->txid . '",
                  "description":"Order #1470884",
                  "notification_url":"http://__/dlocal/ipn",
                  "redirect_url":"https://sandbox.dlocal.com/gmf-apm/payments/M-a5754b57-052c-426e-b1a5-d85643b3e86a"
                 }',
            true,
        );
    }

    protected function getRequestData()
    {
        return json_decode(
            '{
                    "id": "' . $this->pid . '",
                    "amount": 72.00,
                    "status": "does not matter",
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
                    "order_id": "8c113124-a04f-40c0-9585-ef97007fd366",
                    "notification_url": "http://www.merchant.com/notifications",
                    "created_date": "2019-06-26T15:17:31.000+0000"
               }',
            true,
        );
    }
}
