<?php

declare(strict_types=1);

namespace Common\Application\Dto\ApiClient;

class Credentials implements CredentialsInterface
{
    public function __construct(
        private readonly string $apiLogin,
        private readonly string $apiTransKey,
        private readonly string $apiSecretKey,
    ) {}

    public function getApiSecretKey(): string
    {
        return $this->apiSecretKey;
    }

    public function getApiTransKey(): string
    {
        return $this->apiTransKey;
    }

    public function getApiLogin(): string
    {
        return $this->apiLogin;
    }
}
