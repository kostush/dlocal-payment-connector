<?php

declare(strict_types=1);

namespace Checkout\Application\Query\TransactionStatus;

use Common\Application\Dto\ApiClient\CredentialsInterface;

interface TransactionStatusQueryInterface
{
    public function getPid(): string;

    public function getCredentials(): CredentialsInterface;
}
