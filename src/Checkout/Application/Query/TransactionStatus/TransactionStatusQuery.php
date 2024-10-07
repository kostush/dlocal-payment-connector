<?php


declare(strict_types=1);

namespace Checkout\Application\Query\TransactionStatus;

use Common\Application\Dto\ApiClient\CredentialsInterface;

class TransactionStatusQuery implements TransactionStatusQueryInterface
{
    public function __construct(
        private readonly string $pid,
        private readonly CredentialsInterface $credentials,
    ) {}

    public function getPid(): string
    {
        return $this->pid;
    }

    public function getCredentials(): CredentialsInterface
    {
        return $this->credentials;
    }
}
