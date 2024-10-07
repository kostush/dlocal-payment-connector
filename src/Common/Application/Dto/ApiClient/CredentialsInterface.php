<?php

declare(strict_types=1);

namespace Common\Application\Dto\ApiClient;

use PaymentOp\Core\Application\Dto\DtoInterface;

interface CredentialsInterface extends DtoInterface
{
    public function getApiLogin(): string;

    public function getApiTransKey(): string;

    public function getApiSecretKey(): string;
}
