<?php

declare(strict_types=1);

namespace Tests\Acceptance;

use ConnectorCore\Infrastructure\Services\SignatureService;
use ConnectorCore\Tests\Util\Json;
use PaymentOp\Core\Tests\Ecosystem\BaseAcceptanceTestSuite;
use Symfony\Component\HttpFoundation\Response;
use Tests\Util\DbHelper;

class BaseAcceptanceTestCase extends BaseAcceptanceTestSuite
{
    use DbHelper;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareTables($this->entityManager);
    }

    protected function sendRequestFromEngine(
        string $method,
        string $url,
        array $requestData = [],
        int $expectedStatus = Response::HTTP_OK,
        array $headers = [],
    ): array {
        $signature = $this->generateEngineSignature($requestData);
        $defaultHeaders = [
            'HTTP_X-Request-Signature' => $signature,
            'CONTENT_TYPE' => 'application/json',
        ];
        $this->client->request($method, $url, [], [], array_merge($defaultHeaders, $headers), json_encode($requestData));
        self::assertResponseStatusCodeSame($expectedStatus);

        return Json::parse($this->client->getResponse()->getContent());
    }

    protected function generateEngineSignature(array $data): string
    {
        $signatureServise = $this->client->getContainer()->get(SignatureService::class);

        return $signatureServise->generate($data, getenv('ENGINE_SECRET_KEY'));
    }

    protected function assertResponse(array $expected): void
    {
        $actual = Json::parse($this->client->getResponse()->getContent());
        self::assertEquals($expected, $actual);
    }
}
