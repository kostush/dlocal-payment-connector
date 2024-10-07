<?php

namespace Checkout\Application\Dto\Checkout;

class Customer implements CustomerInterface
{
    public function __construct(
        private readonly string $email,
        private readonly string $name,
        private readonly string $document,
        private readonly string $phone,
        private readonly string $addressCity,
        private readonly string $addressStreet,
        private readonly string $addressNumber,
    ) {}

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDocument(): string
    {
        return $this->document;
    }

    public function getPhone(): string
    {
        return $this->phone;
    }

    public function getAddressSity(): string
    {
        return $this->addressCity;
    }

    public function getAddressStreet(): string
    {
        return $this->addressStreet;
    }

    public function getAddressNumber(): string
    {
        return $this->addressNumber;
    }
}
