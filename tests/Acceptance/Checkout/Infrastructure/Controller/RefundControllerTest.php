<?php

declare(strict_types=1);

namespace Tests\Acceptance\Checkout\Infrastructure\Controller;

use Common\Infrastructure\{
    Exception\ProviderClientException,
    Factory\ProviderClientFactory,
    Services\ProviderClient
};
use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;

class RefundControllerTest extends BaseAcceptanceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    public function testCreateRefundWhenStatusFailedOrOtherProviderException(): void
    {
        $status = 'error';
        $this->setProviderStub($status);
        $response = $this->sendRequestFromEngine(
            'POST',
            '/refund',
            $this->getRequestData(),
            Response::HTTP_UNPROCESSABLE_ENTITY,
        );

        self::assertEmpty($response['data']);
        self::assertNotEmpty($response['errors']);
        self::assertArrayHasKey('message', $response['errors'][0]);
        self::assertArrayHasKey('code', $response['errors'][0]);
        self::assertArrayHasKey('meta', $response['errors'][0]);
    }

    public function testCreateRefundPendingStatus(): void
    {
        $status = 'PENDING';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);

        $response = $this->sendRequestFromEngine(
            'POST',
            '/refund',
            $this->getRequestData(),
        );

        self::assertEmpty($response['errors']);
        self::assertNotEmpty($response['data']);
        self::assertEquals(
            [
                'data' => [
                    'pid' => $providerResponseData['id'],
                    'refund' => [],
                ],
                'errors' => [],
            ],
            $response,
        );
    }

    public function testCreateRefundSuccesfully(): void
    {
        $status = 'SUCCESS';
        $this->setProviderStub($status);
        $providerResponseData = $this->getProviderResponseData($status);

        $response = $this->sendRequestFromEngine(
            'POST',
            '/refund',
            $this->getRequestData(),
        );

        self::assertEmpty($response['errors']);
        self::assertNotEmpty($response['data']);
        self::assertEquals(
            [
                'data' => [
                    'pid' => $providerResponseData['id'],
                    'refund' => [],
                ],
                'errors' => [],
            ],
            $response,
        );
    }

    public function testTransactionStatusRequestValidation(): void
    {
        $response = $this->sendRequestFromEngine('POST', '/refund', [], Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertEquals($this->getExpectedValidationErrorData(), $response);
    }

    private function getExpectedValidationErrorData()
    {
        return [
            'data' => [],
            'errors' => [
                [
                    'message' => 'srcTxid: This value should not be blank.',
                    'code' => 'srcTxid',
                    'meta' => [],
                ],
                [
                    'message' => 'invoiceId: This value should not be blank.',
                    'code' => 'invoiceId',
                    'meta' => [],
                ],
                [
                    'message' => 'refundId: This value should not be blank.',
                    'code' => 'refundId',
                    'meta' => [],
                ],
                [
                    'message' => 'amount: This value should not be blank.',
                    'code' => 'amount',
                    'meta' => [],
                ],
                [
                    'message' => 'currency: This value should not be blank.',
                    'code' => 'currency',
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
