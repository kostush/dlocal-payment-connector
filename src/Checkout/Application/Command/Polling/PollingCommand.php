<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Polling;

use Common\Application\Dto\ApiClient\CredentialsInterface;

class PollingCommand implements PollingCommandInterface
{
    public function __construct(
        private readonly string $txid,
        private readonly string $pid,
        private readonly array $additionalAccessData,
        private readonly string $resultUrl,
        private readonly string $failUrl,
        private readonly CredentialsInterface $credentials,
    ) {}

    public function getTxid(): string
    {
        return $this->txid;
    }

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getAdditionalAccessData(): array
    {
        return $this->additionalAccessData;
    }

    public function getFailUrl(): string
    {
        return $this->failUrl;
    }

    public function getResultUrl(): string
    {
        return $this->resultUrl;
    }

    public function getCredentials(): CredentialsInterface
    {
        return $this->credentials;
    }
}
