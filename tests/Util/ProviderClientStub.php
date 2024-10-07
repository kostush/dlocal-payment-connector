<?php

declare(strict_types=1);

namespace Tests\Util;

use Checkout\Application\Command\Checkout\CheckoutCommandInterface;
use Common\Infrastructure\Services\ProviderClientInterface;

class ProviderClientStub implements ProviderClientInterface
{
    public const PREFIX = 'Pid_';

    public const PREFIX_SUCCESS = 'SuccessPid_';

    public const PREFIX_FAILURE = 'FailurePid_';

    public function createInvoice(CheckoutCommandInterface $command): array
    {
        return [
            'id' => uniqid(self::PREFIX),
            'payment_method_flow' => 'REDIRECT',
            'status' => 'PENDING',
            'status_detail' => 'The payment is pending.',
            'status_code' => '100',
        ];
    }

    public function getLastRequest(): array
    {
        return [];
    }

    public function getInvoice(string $pid): array
    {
        return [
            'id' => $pid,
            'status' => 'PENDING',
            'status_detail' => 'The payment is pending.',
            'status_code' => '100',
            'redirect_url' => 'https://redirect_url',
        ];
    }

    public function setLastRequest(array $lastRequest): void
    {
        $this->request = $lastRequest;
    }

    public function getSignature(string $dateTime, $data): string
    {
        return 'signature';
    }
}
