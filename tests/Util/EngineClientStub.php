<?php

declare(strict_types=1);

namespace Tests\Util;

use Common\Infrastructure\Services\EngineClientInterface;

class EngineClientStub implements EngineClientInterface
{
    private static array $requests = [];

    public function updateStatus(array $request): array
    {
        self::$requests['updateStatus'] = func_get_args();

        return [];
    }

    public function updateAccessData(string $txid, array $data): array
    {
        self::$requests['updateAccessData'] = func_get_args();

        return [];
    }

    public function getTransactionInfo(string $txid): array
    {
        self::$requests['getTransactionInfo'] = func_get_args();

        return [
            'data' => [
                'identifier' => '10113124-a04f-40c0-9585-ef97007fd370',
                'pid' => 'R-628687-1ac46ffb-7007-4ef8-ad3f-147e0c883467',
                'shopConfig' => [
                    'API_SECRET_KEY' => '**secret_key***',
                    'API_LOGIN' => 'api-login',
                    'API_TRANS_KEY' => 'api-trans-key',
                ],
                'order' => [
                    "amount" => 2.98,
                    "currency" => "USD",
                ],
                'status' => 'new'
            ],
        ];
    }

    public function acceptRefund(string $pid, string $txid, array $extraData): array
    {
        self::$requests['acceptRefund'] = func_get_args();

        return [];
    }

    public function rejectRefund(string $pid, string $txid, string $error, array $extraData): array
    {
        self::$requests['rejectRefund'] = func_get_args();

        return [];
    }

    public static function getRequests(): array
    {
        return self::$requests;
    }

    public static function clearRequests(): void
    {
        self::$requests = [];
    }
}
