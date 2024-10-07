<?php

declare(strict_types=1);

namespace Tests\Acceptance\Common\Infrastructure\Controller\V1;

use ConnectorCore\Tests\Util\Json;
use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;

class HealthControllerTest extends BaseAcceptanceTestCase
{
    public function testGetHealthCheck(): void
    {
        $this->client->request('GET', '/v1/common/health');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        self::assertJsonStringEqualsJsonString(Json::stringify([
            'data' => [
                ['name' => 'directoryIsWriteable', 'success' => true],
                ['name' => 'postgresCheck', 'success' => true],
            ],
            'errors' => [],
        ]), $this->client->getResponse()->getContent());
    }
}
