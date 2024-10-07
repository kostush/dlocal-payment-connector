<?php

declare(strict_types=1);

namespace Common\Application\Dto\ApiClient;

use PaymentOp\Core\Application\Dto\DtoInterface;

interface MerchantInterface extends DtoInterface
{
    public function getId(): int;

    public function geSite(): string;
}
