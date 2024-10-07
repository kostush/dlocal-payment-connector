<?php

declare(strict_types=1);

namespace Common\Application\Dto\ApiClient;

class Merchant implements MerchantInterface
{
    public function __construct(
        private int $id,
        private string $site,
    ) {}

    public function getId(): int
    {
        return $this->id;
    }

    public function geSite(): string
    {
        return $this->site;
    }
}
