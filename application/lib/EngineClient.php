<?php

namespace Lib;

use GuzzleHttp\{Client, Exception\RequestException, RequestOptions};
use JsonException;
use Throwable;

/**
 * Class EngineClient
 * @package Lib
 */
class EngineClient
{
    /**
     * @var Client
     */
    private Client $client;

    /**
     * @return EngineClient
     */
    public static function create(): EngineClient
    {
        return new self(getenv('ENGINE_BASE_URI'));
    }

    /**
     * @param string $baseUri
     */
    public function __construct(string $baseUri)
    {
        $this->client = new Client(['base_uri' => $baseUri]);
    }

    /**
     * @param array $request
     * @param bool $force
     *
     * @return array
     *
     * @throws RequestException
     * @throws Throwable
     */
    public function updateStatus(array $request, bool $force): array
    {
        return $this->sendRequest(
            $force ? '/v1/checkout/operate-force' : '/v1/checkout/operate',
            $request,
            10
        );
    }

    /**
     * @param string $txid
     * @param array $data
     *
     * @return array
     * @throws \JsonException
     */
    public function updateAccessData(string $txid, array $data): array
    {
        return $this->sendRequest(
            '/v1/checkout/tx/access-data/update',
            [
                'transactionIdentifier' => $txid,
                'data' => $data,
            ]
        );
    }

    /**
     * Reject refund.
     *
     * @param string $pid
     * @param string $txid
     * @param string $error
     * @param array $extraData
     *
     * @return array
     * @throws \JsonException
     */
    public function rejectRefund(string $pid, string $txid, string $error, array $extraData): array
    {
        return $this->sendRequest(
            '/v1/webhooks/refunds/rejected',
            [
                'pid' => $pid,
                'srcTxId' => $txid,
                'extraData' => $extraData,
                'message' => $error,
            ]
        );
    }

    /**
     * Accept refund.
     *
     * @param string $pid
     * @param string $txid
     * @param array $extraData
     *
     * @return array
     * @throws \JsonException
     */
    public function acceptRefund(string $pid, string $txid, array $extraData): array
    {
        return $this->sendRequest(
            '/v1/webhooks/refunds/accepted',
            [
                'pid' => $pid,
                'srcTxId' => $txid,
                'extraData' => $extraData,
            ]
        );
    }

    /**
     * @param string $pid
     *
     * @return array
     *
     * @throws RequestException
     * @throws Throwable
     */
    public function getTransactionInfoByPid(string $pid): array
    {
        return $this->sendRequest("/v1/transactions/{$pid}/payment-info");
    }

    /**
     * @param string $txid
     *
     * @return array
     * @throws JsonException
     */
    public function getTransactionInfo(string $txid): array
    {
        return $this->sendRequest("/v1/transactions/{$txid}/payment-info");
    }

    /**
     * @param string $uri
     * @param array $requestData
     * @param int $countAttempts
     *
     * @return array
     * @throws \JsonException
     */
    private function sendRequest(string $uri, array $requestData = [], int $countAttempts = 1): array
    {
        $requestOptions = [
            RequestOptions::HEADERS => [
                'User-Agent' => 'dLocal connector',
            ],
        ];
        if ($requestData) {
            $requestOptions[RequestOptions::JSON] = $requestData;
        }
        $attempt = 1;

        do {
            try {
                $response = $requestData
                    ? $this->client->post($uri, $requestOptions)
                    : $this->client->get($uri, $requestOptions);

                return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
            } catch (RequestException $e) {
                if ($attempt < $countAttempts) {
                    writeError(
                        'sendRequest ' . $uri . ' attempt ' . $attempt,
                        [
                            'request' => $requestOptions,
                            'response' => $e->getResponse()->getBody()->getContents(),
                            'message' => $e->getMessage(),
                        ]

                    );
                    sleep(2);
                }
            }
        } while ($attempt++ < $countAttempts);

        throw $e;
    }
}
