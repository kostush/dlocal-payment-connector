<?php

declare(strict_types=1);

namespace Common\Infrastructure\Factory;

use Common\Application\Dto\ApiClient\CredentialsInterface;
use Common\Infrastructure\Services\ProviderClientInterface;

interface ProviderClientFactoryInterface
{
    public function createClient(
        CredentialsInterface $credentials,
    ): ProviderClientInterface;
}
