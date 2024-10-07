<?php

declare(strict_types=1);

namespace Tests\Integration\Application\Checkout\Services\Checkout;

use Checkout\Application\ConstantBag\TransactionStatusBag;
use Checkout\Application\Factory\Checkout\CheckoutTransactionFactory;
use Checkout\Infrastructure\Repository\Checkout\ORMCheckoutTransactionRepository;
use Common\Infrastructure\Exception\ProviderClientException;
use ConnectorCore\Domain\Api\Ipn\IpnInterface;
use ConnectorCore\Infrastructure\Repository\Ipn\IpnRepository;
use Common\Infrastructure\{
    Factory\ProviderClientFactory,
    Services\ProviderClient,
};
use PaymentOp\Core\Application\Factory\Identifier\{IntIdentifierFactory,StringIdentifierFactory};
use PaymentOp\Core\Application\Factory\Money\MoneyFactory;
use Tests\Integration\BaseIntegrationTestCase;

class PollingServiceTest extends BaseIntegrationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->target = static::getContainer()->get('PollingServiceAlias');
        $this->factory = static::getContainer()->get('PollingCommandFactoryAlias');
        $this->repository = $this->getContainer()->get(ORMCheckoutTransactionRepository::class);
        $this->moneyactory = $this->getContainer()->get(MoneyFactory::class);
        $this->stringIdentifierFactory = $this->getContainer()->get(StringIdentifierFactory::class);
        $this->checoutTransactionFactory = $this->getContainer()->get(CheckoutTransactionFactory::class);
        $this->ipnRepository = $this->getContainer()->get(IpnRepository::class);
        $this->intIdentifierFactory = $this->getContainer()->get(IntIdentifierFactory::class);
        $this->entityId = 1;
        $this->txid = '10113124-a04f-40c0-9585-ef97007fd370';
        $this->pid = 'R-628687-1ac46ffb-7007-4ef8-ad3f-147e0c883467';
        $this->insertRecord('checkout_transaction', [
            'id' => '1',
            'txid' => "'" . $this->txid . "'",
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

    public function testPollWhenProviderReturnPending(): void
    {
        $status = 'PENDING';
        $this->setProviderStub($status);
        $requestData = $this->getRequestData();

        $pid = $this->stringIdentifierFactory->create($requestData['pid']);
        $statusBefore =  $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();

        $command = $this->createCommand();
        $response = $this->target->poll($command);
        $statusAfter = $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_PENDING, $response->getStatus());
        self::assertEquals($statusBefore, $statusAfter);
        self::assertEquals($requestData['additionalAccessData']['redirect_url'], $response->getFormUrl());
    }

    public function testPollWhenProviderReturnPaid(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $requestData = $this->getRequestData();

        $pid = $this->stringIdentifierFactory->create($requestData['pid']);
        $statusBefore =  $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();

        $command = $this->createCommand();
        $response = $this->target->poll($command);
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $response->getStatus());

        $statusAfter = $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();
        self::assertNotEquals($statusBefore, $statusAfter);
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_SUCCESS, $statusAfter);
        self::assertEquals('', $response->getFormUrl());

        $ipn =  $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipn);
        self::assertEquals('checkout', $ipn->getType());
    }

    public function testPollWhenProviderReturnRejected(): void
    {
        $status = 'REJECTED';
        $this->setProviderStub($status);
        $requestData = $this->getRequestData();

        $pid = $this->stringIdentifierFactory->create($requestData['pid']);
        $statusBefore =  $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();

        $command = $this->createCommand();
        $response = $this->target->poll($command);
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $response->getStatus());

        $statusAfter = $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();
        self::assertNotEquals($statusBefore, $statusAfter);
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_FAIL, $statusAfter);
        self::assertEquals('', $response->getFormUrl());

        $ipn =  $this->ipnRepository->findByEntityIdentifier($this->intIdentifierFactory->create($this->entityId));
        self::assertInstanceOf(IpnInterface::class, $ipn);
        self::assertEquals('checkout', $ipn->getType());
    }

    public function testPollWhenProviderReturnError(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $requestData = $this->getRequestData();

        $pid = $this->stringIdentifierFactory->create($requestData['pid']);
        $statusBefore =  $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();

        $command = $this->createCommand();
        $response = $this->target->poll($command);
        $statusAfter = $this->repository->findByPid($pid)->makeSnapshot()->getStatus()->getValue();
        self::assertEquals(TransactionStatusBag::ENGINE_STATUS_PENDING, $response->getStatus());
        self::assertEquals($statusBefore, $statusAfter);
        self::assertEquals($requestData['additionalAccessData']['redirect_url'], $response->getFormUrl());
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
                new ProviderClientException(
                    'Payment not found',
                    '4000',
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
            'pid' => $this->pid,
            'txid' =>  $this->txid,
            'additionalAccessData' => [
                'redirect_url' => 'https://sandbox.dlocal.com/gmf-apm/payments/M-18d5e26a-d660-488a-9d4c-7069f9351e8e',
            ],
            'shopConfig' => $this->getShopConfig(),
            'resultUrl' => 'result-url',
            'failUrl' => 'fail-url',
            'order' => [],
            'customer' => [],
        ];
    }

    private function createCommand()
    {
        $requestData = $this->getRequestData();

        return $this->factory->create(
            [
                'pid' => $requestData['pid'],
                'txid' =>  $requestData['txid'],
                'additionalAccessData' => $requestData['additionalAccessData'],
                'resultUrl' => $requestData['resultUrl'],
                'failUrl' => $requestData['failUrl'],
                'shopConfig' => $requestData['shopConfig'],
            ],
        );
    }
}
