<?php

declare(strict_types=1);

namespace Tests\Acceptance\Checkout\Infrastructure\Controller;

use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactory,
    Services\ProviderClient,};
use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;

class TransactionStatusControllerTest extends BaseAcceptanceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testGetStatusFailed(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);

        $response = $this->sendRequestFromEngine(
            'POST',
            '/transaction-status',
            $this->createRequestData($providerResponseData['id']),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );

        self::assertEmpty($response['data']);
        self::assertNotEmpty($response['errors']);
        self::assertArrayHasKey('message', $response['errors'][0]);
        self::assertArrayHasKey('code', $response['errors'][0]);
        self::assertArrayHasKey('meta', $response['errors'][0]);
    }

    public function testGetStatusSuccesfully(): void
    {
        $status = 'PAID';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);

        $response = $this->sendRequestFromEngine(
            'POST',
            '/transaction-status',
            $this->createRequestData($providerResponseData['id']),
        );

        self::assertEmpty($response['errors']);
        self::assertNotEmpty($response['data']);
        self::assertEquals(
            [
                'data' => [
                    'pid' => $providerResponseData['id'],
                    'transactionStatus' => 'success',
                    'transactionData' => $providerResponseData,
                    'amount' => $providerResponseData['amount'],
                    'currency' => $providerResponseData['currency'],

                ],
                'errors' => [],
            ],
            $response,
        );
    }

    public function testTransactionStatusRequestValidation(): void
    {
        $response = $this->sendRequestFromEngine('POST', '/transaction-status', [], Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertEquals($this->getExpectedValidationErrorData(), $response);
    }

    private function createRequestData($pid)
    {
        return [
            'pid' => $pid,
            'shopConfig' => $this->getShopConfig(),
        ];
    }

    private function getExpectedValidationErrorData()
    {
        return [
            'data' => [],
            'errors' => [
                [
                    'message' => 'pid: This value should not be blank.',
                    'code' => 'pid',
                    'meta' => [],
                ],
                [
                    'message' => 'shopConfig: This value should not be blank.',
                    'code' => 'shopConfig',
                    'meta' => [],
                ],
            ],
        ];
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
}
