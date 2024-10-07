<?php

declare(strict_types=1);

namespace Checkout\Application\Command\Polling;

use Common\Application\Dto\ApiClient\CredentialsInterface;
use PaymentOp\Core\Application\Dto\DtoInterface;

interface PollingCommandInterface extends DtoInterface
{
    public function getTxid(): string;

    public function getPid(): string;

    public function getAdditionalAccessData(): array;

    public function getFailUrl(): string;

    public function getResultUrl(): string;

    public function getCredentials(): CredentialsInterface;
}
