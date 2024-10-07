<?php

declare(strict_types=1);

namespace Checkout\Application\DtoFactory\Checkout;

use Checkout\Application\Dto\Checkout\{
    Customer,
    CustomerInterface,};

class CustomerFactory implements CustomerFactoryInterface
{
    public function create(
        string $email,
        string $name,
        string $document,
        string $phone,
        string $addressCity,
        string $addressStreet,
        string $addressNumber,
    ): CustomerInterface {
        return new Customer(
            $email,
            $name,
            $document,
            $phone,
            $addressCity,
            $addressStreet,
            $addressNumber,
        );
    }
}
