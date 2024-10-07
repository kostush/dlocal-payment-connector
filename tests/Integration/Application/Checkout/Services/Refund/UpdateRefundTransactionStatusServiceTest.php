<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\Refund;

use Checkout\Application\{ConstantBag\CoreIpn,ConstantBag\TransactionStatusBag};
use Checkout\Application\EventListener\Refund\RefundTransactionStatusChangedToFinishEventListener;
use Checkout\Application\Factory\Refund\RefundTransactionFactory;
use Checkout\Domain\Api\Refund\RefundTransactionInterface;
use Checkout\Infrastructure\Repository\Refund\ORMRefundTransactionRepository;
use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactory,
    Services\ProviderClient
};
use ConnectorCore\Application\DtoFactory\Ipn\CreateIpnCommandFactory;
use ConnectorCore\Application\Services\Ipn\IpnCommandService;
use ConnectorCore\Domain\Api\Ipn\IpnInterface;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use Monolog\Logger;
use PaymentOp\Core\Application\Factory\Identifier\{IntIdentifierFactory,StringIdentifierFactory};
use Tests\Integration\BaseIntegrationTestCase;

class UpdateRefundTransactionStatusServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('UpdateRefundTransactionServiceAlias');
        $this->factory = static::getContainer()->get('RefundIpnCommandFactoryAlias');
        $this->repository = $this->getContainer()->get(ORMRefundTransactionRepository::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(RefundTransactionFactory::class);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
        $this->entityId = 1;
        $this->srcTxid = '10113124-a04f-40c0-9585-ef97007fd370';
        $this->pid = 'REF-628687-4a43c698-290d-484d-b161-adac2abc7c9d';
        $this->invoiceId = 'R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe';
        $this->insertRecord('refund_transaction', [
            'id' => '1',
            'src_txid' => "'$this->srcTxid '",
            'refund_id' => "'new3_refund-engine-id-8793-4023-b14a-9ffc591a6f32'",
            'invoice_id' => "'" . $this->invoiceId . "'",
            'pid' => "'" . $this->pid . "'",
            'status' => "'" . TransactionStatusBag::ENGINE_STATUS_PENDING . "'",
            'data' => ['Refund data' => 'data'],
            'created_at' => time(),
        ]);
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenSuccessStatusRecieved(): void
    {
        $status = 'SUCCESS';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        $this->target->update($command);

        $refundTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('refund', $ipnAfterRequest->getType());
        self::assertEquals('refund.accepted', $ipnAfterRequest->getData()['event']);
        // emi use V2 webhook route
        self::assertEquals(getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_V2_WEBHOOK_REFUND_URL, $ipnAfterRequest->getUrl());
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenSuccessStatusRecievedPSP(): void
    {
        putenv('PRODUCT_NAME=psp'); // base PRODUCT_NAME=emi in env
        $listenerWithPspRpoductNameFromEnv = new RefundTransactionStatusChangedToFinishEventListener(
            $this->getContainer()->get(ORMRefundTransactionRepository::class),
            $this->getContainer()->get(CreateIpnCommandFactory::class),
            $this->getContainer()->get(IpnCommandService::class),
            $this->getContainer()->get(StringIdentifierFactory::class),
            $this->getContainer()->get(IpnRepository::class),
            new Logger('event.app'),
            getenv('ENGINE_BASE_URI'),
            getenv('PRODUCT_NAME'),
        );
        $this->getContainer()->set(RefundTransactionStatusChangedToFinishEventListener::class, $listenerWithPspRpoductNameFromEnv);
        $status = 'SUCCESS';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        $this->target->update($command);

        $refundTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('refund', $ipnAfterRequest->getType());
        self::assertEquals('', $ipnAfterRequest->getData()['event']);
        // now psp use V1 webhook route
        self::assertEquals(
            getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_V1_WEBHOOK_REFUND_ACCEPTED_URL,
            $ipnAfterRequest->getUrl(),
        );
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
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        $this->target->update($command);

        $refundTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('fail', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('refund', $ipnAfterRequest->getType());
        self::assertEquals('refund.rejected', $ipnAfterRequest->getData()['event']);
    }

    public function testShouldUpdateExistingTransactionAndCreateIpnWhenRejectedStatusRecievedPSP(): void
    {
        putenv('PRODUCT_NAME=psp'); // base PRODUCT_NAME=emi in env
        $listenerWithPspRpoductNameFromEnv = new RefundTransactionStatusChangedToFinishEventListener(
            $this->getContainer()->get(ORMRefundTransactionRepository::class),
            $this->getContainer()->get(CreateIpnCommandFactory::class),
            $this->getContainer()->get(IpnCommandService::class),
            $this->getContainer()->get(StringIdentifierFactory::class),
            $this->getContainer()->get(IpnRepository::class),
            new Logger('event.app'),
            getenv('ENGINE_BASE_URI'),
            getenv('PRODUCT_NAME'),
        );
        $this->getContainer()->set(RefundTransactionStatusChangedToFinishEventListener::class, $listenerWithPspRpoductNameFromEnv);
        $status = 'REJECTED';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        $this->target->update($command);

        $refundTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('fail', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('refund', $ipnAfterRequest->getType());
        self::assertEquals('', $ipnAfterRequest->getData()['event']);
        // now psp use V1 webhook route
        self::assertEquals(
            getenv('ENGINE_BASE_URI') . CoreIpn::ENGINE_V1_WEBHOOK_REFUND_REJECTED_URL,
            $ipnAfterRequest->getUrl(),
        );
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
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        $this->target->update($command);

        $refundTransactionAfterTest = $this->repository->findByPid($pid);
        self::assertInstanceOf(RefundTransactionInterface::class, $refundTransactionAfterTest);
        self::assertEquals($providerResponseData['id'], $refundTransactionAfterTest->makeSnapshot()->getPid());
        self::assertEquals('success', $refundTransactionAfterTest->makeSnapshot()->getStatus()->getValue());

        $ipnAfterRequest = $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipnAfterRequest);
        self::assertEquals($this->entityId, $ipnAfterRequest->getEntityIdentifier());
        self::assertNotEmpty($ipnAfterRequest->getData());
        self::assertEquals('refund', $ipnAfterRequest->getType());
        self::assertEquals('refund.accepted', $ipnAfterRequest->getData()['event']);
    }

    public function testShouldNotUpdateExistingTransactionAndDidNotCreateIpnWhenExceptionRecieved(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);
        $requestData = $this->getRequestData();
        $pid = $this->stringIdentifierFactory->create($requestData['id']);

        $command = $this->factory->create(
            [
                'srcTxid' => $requestData['order_id'],
                'pid' => $requestData['id'],
                'invoiceId' => $requestData['payment_id'],
            ],
        );

        self::expectException(ProviderClientException::class);
        self::expectExceptionMessage('Payment not found');
        $this->target->update($command);
    }

    private function setProviderStub($status): void
    {
        $providerClientStub = $this->createStub(ProviderClient::class);

        if ($status !== 'error') {
            $providerClientStub->method('getRefund')->willReturn(
                $this->getProviderResponseData($status),
            );
        } else {
            $providerClientStub->method('getRefund')->willThrowException(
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
                  "id": "REF-628687-4a43c698-290d-484d-b161-adac2abc7c9d",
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

    protected function getRequestData()
    {
        return json_decode(
            '{
                "id": "REF-628687-4a43c698-290d-484d-b161-adac2abc7c9d",
                "payment_id": "R-628687-d3bc8d13-2d43-42b6-baf7-6bf18d864ebe",
                "order_id": "10113124-a04f-40c0-9585-ef97007fd370"
             }',
            true,
        );
    }
}
