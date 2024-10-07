<?php

namespace Checkout\Application\Dto\Checkout;

use PaymentOp\Core\Application\Dto\DtoInterface;

interface CustomerInterface extends DtoInterface
{
    public function getName(): string;

    public function getEmail(): string;

    public function getDocument(): string;

    public function getPhone(): string;

    public function getAddressSity(): string;

    public function getAddressStreet(): string;

    public function getAddressNumber(): string;
}
