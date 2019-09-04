<?php

namespace Lib;

use GuzzleHttp\Client;
use GuzzleHttp\RequestOptions;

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
     * @return \Lib\EngineClient
     */
    public static function create() : EngineClient
    {
        return new self(\getenv('ENGINE_BASE_URI'));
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
     *
     * @return array
     *
     * @throws \GuzzleHttp\Exception\RequestException
     * @throws \Throwable
     */
    public function updateStatus(array $request) : array
    {
        $response = $this->client->post('/v1/checkout/operate', [
            RequestOptions::JSON => $request
        ]);

        return \json_decode($response->getBody()->getContents(), true);
    }

    /**
     * @param string $txid
     * @param array $data
     *
     * @return array
     *
     * @throws \GuzzleHttp\Exception\RequestException
     * @throws \Throwable
     */
    public function updateAccessData(string $txid, array $data) : array
    {
        $response = $this->client->post('/v1/checkout/tx/access-data/update', [
            RequestOptions::JSON => [
                'transactionIdentifier' => $txid,
                'data' => $data,
            ]
        ]);

        return \json_decode($response->getBody()->getContents(), true);
    }
}
