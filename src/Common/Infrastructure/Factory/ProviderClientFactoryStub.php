<?php

declare(strict_types=1);

namespace Common\Infrastructure\Factory;

use Common\Application\Dto\ApiClient\CredentialsInterface;
use Common\Infrastructure\Services\ProviderClientInterface;
use Tests\Util\ProviderClientStub;

class ProviderClientFactoryStub implements ProviderClientFactoryInterface
{
    public function createClient(
        CredentialsInterface $credentials,
    ): ProviderClientInterface {
        return new ProviderClientStub();
    }
}
