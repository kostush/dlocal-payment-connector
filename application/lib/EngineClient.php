<?php

namespace Lib;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\RequestOptions;
use JsonException;
use Throwable;

/**
 * Class EngineClient
 * @package Lib
 */
class EngineClient
{
    /**
     * @var \GuzzleHttp\Client
     */
    private $client;

    /**
     * User agent.
     */
    private const USER_AGENT = 'PayOp dLocal connector';

    /**
     * @return \Lib\EngineClient
     */
    public static function create() : EngineClient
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
    public function updateStatus(array $request, bool $force) : array
    {
        $response = $this->client->post(
            $force ? '/v1/checkout/operate-force' : '/v1/checkout/operate',
            [
                RequestOptions::HEADERS => [
                    'User-Agent' => self::USER_AGENT,
                ],
                RequestOptions::JSON    => $request
            ]
        );

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param string $txid
     * @param array $data
     *
     * @return array
     *
     * @throws RequestException
     * @throws Throwable
     */
    public function updateAccessData(string $txid, array $data) : array
    {
        $response = $this->client->post('/v1/checkout/tx/access-data/update', [
            RequestOptions::HEADERS => [
                'User-Agent' => self::USER_AGENT,
            ],
            RequestOptions::JSON => [
                'transactionIdentifier' => $txid,
                'data' => $data,
            ]
        ]);

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Reject refund.
     *
     * @param string $refundId
     * @param string $txid
     * @param string $error
     * @param array $extraData
     *
     * @return array
     * @throws JsonException
     */
    public function rejectRefund(string $refundId, string $txid, string $error, array $extraData) : array
    {
        $response = $this->client->post('/v1/webhooks/refunds/rejected', [
            RequestOptions::HEADERS => [
                'User-Agent' => self::USER_AGENT,
            ],
            RequestOptions::JSON => [
                'pid' => $refundId,
                'srcTxId' => $txid,
                'extraData' => $extraData,
                'message' => $error,
            ],
        ]);

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Accept refund.
     *
     * @param string $refundId
     * @param string $txid
     * @param array $extraData
     *
     * @return array
     * @throws JsonException
     */
    public function acceptRefund(string $refundId, string $txid, array $extraData) : array
    {
        $response = $this->client->post('/v1/webhooks/refunds/accepted', [
            RequestOptions::HEADERS => [
                'User-Agent' => self::USER_AGENT,
            ],
            RequestOptions::JSON => [
                'pid' => $refundId,
                'srcTxId' => $txid,
                'extraData' => $extraData,
            ],
        ]);

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @param string $pid
     *
     * @return array
     *
     * @throws RequestException
     * @throws Throwable
     */
    public function getTransactionInfoByPid(string $pid) : array
    {
        $response = $this->client->get("/v1/transactions/{$pid}/payment-info");

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }


    /**
     * @param string $txid
     *
     * @return array
     * @throws JsonException
     */
    public function getTransactionInfo(string $txid) : array
    {
        $response = $this->client->get("/v1/transactions/{$txid}/payment-info");

        return json_decode($response->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
    }
}
