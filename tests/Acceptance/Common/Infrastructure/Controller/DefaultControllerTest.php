<?php

declare(strict_types=1);

namespace Tests\Acceptance\Common\Infrastructure\Controller;

use Symfony\Component\HttpFoundation\Response;
use Tests\Acceptance\BaseAcceptanceTestCase;

class DefaultControllerTest extends BaseAcceptanceTestCase
{
    public function testGetDefaultPage(): void
    {
        $this->client->request('GET', '/');
        self::assertResponseStatusCodeSame(Response::HTTP_OK);
        $this->assertResponse([
            'data' => [],
            'errors' => [],
        ]);
    }
}
