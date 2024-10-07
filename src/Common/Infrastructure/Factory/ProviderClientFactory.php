<?php

declare(strict_types=1);

namespace Common\Infrastructure\Factory;

use Checkout\Application\Services\ApiClient\PaymentMethodConverterInterface;
use Common\Application\Dto\ApiClient\CredentialsInterface;
use Common\Infrastructure\Services\ProviderClient;
use Common\Infrastructure\Services\ProviderClientInterface;
use GuzzleHttp\Client;
use Psr\Log\LoggerInterface;

class ProviderClientFactory implements ProviderClientFactoryInterface
{
    public function __construct(
        private Client $client,
        private readonly LoggerInterface $logger,
        private readonly string $notificationUrl,
        private readonly string $refundNotificationUrl,
        private readonly PaymentMethodConverterInterface $paymentMethodConverter,
    ) {}

    public function createClient(
        CredentialsInterface $credentials,
    ): ProviderClientInterface {
        return new ProviderClient(
            $this->client,
            $this->logger,
            $credentials,
            $this->notificationUrl,
            $this->refundNotificationUrl,
            $this->paymentMethodConverter,
        );
    }
}
