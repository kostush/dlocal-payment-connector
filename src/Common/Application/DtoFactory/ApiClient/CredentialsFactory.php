<?php

declare(strict_types=1);

namespace Common\Application\DtoFactory\ApiClient;

use Common\Application\Dto\ApiClient\Credentials;
use Common\Application\Dto\ApiClient\CredentialsInterface;

class CredentialsFactory implements CredentialsFactoryInterface
{
    public function create(
        string $apiLogin,
        string $apiTransKey,
        string $apiSecretKey,
    ): CredentialsInterface {
        return new Credentials(
            $apiLogin,
            $apiTransKey,
            $apiSecretKey,
        );
    }
}
