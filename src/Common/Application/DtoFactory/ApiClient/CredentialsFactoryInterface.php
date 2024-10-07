<?php

declare(strict_types=1);

namespace Common\Application\DtoFactory\ApiClient;

use Common\Application\Dto\ApiClient\CredentialsInterface;

interface CredentialsFactoryInterface
{
    public function create(
        string $apiLogin,
        string $apiTransKey,
        string $apiSecretKey,
    ): CredentialsInterface;
}
