<?php

declare(strict_types=1);

namespace Common\Infrastructure\Services;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;
use Psr\Log\LoggerInterface;

class EngineClient implements EngineClientInterface
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly LoggerInterface $logger,
    ) {}

    public function updateStatus(array $request): array
    {
        return $this->sendRequest(
            '/v1/checkout/operate-force',
            $request,
        );
    }

    public function updateAccessData(string $txid, array $data): array
    {
        return $this->sendRequest(
            '/v1/checkout/tx/access-data/update',
            [
                'transactionIdentifier' => $txid,
                'data' => $data,
            ],
        );
    }

    public function getTransactionInfo(string $txid): array
    {
        return $this->sendRequest("/v1/transactions/{$txid}/payment-info");
    }

    private function sendRequest(string $uri, array $requestData = [], int $countAttempts = 10): array
    {
        $requestOptions = [
            RequestOptions::HEADERS => [
                'User-Agent' => 'Dlocal connector',
            ],
        ];

        if ($requestData) {
            $requestOptions[RequestOptions::JSON] = $requestData;
        }

        $attempt = 1;

        do {
            try {
                $response = $requestData
                    ? $this->client->request('post', $uri, $requestOptions)
                    : $this->client->request('get', $uri, $requestOptions);

                return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
            } catch (RequestException $e) {
                if ($attempt < $countAttempts) {
                    $this->logger->error(
                        'Engine client. SendRequest ' . $uri . ' attempt ' . $attempt,
                        $requestOptions,
                    );
                    sleep(5);
                }
            }
        } while ($attempt++ < $countAttempts);

        throw $e;
    }
}
