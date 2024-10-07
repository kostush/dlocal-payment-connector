<?php

declare(strict_types=1);

namespace Common\Infrastructure\Services;

interface EngineClientInterface
{
    public function updateStatus(array $request): array;

    public function updateAccessData(string $txid, array $data): array;

    public function getTransactionInfo(string $txid): array;
}
