<?php

namespace App\Models;

/**
 * Class Address
 * 
 * Objek nilai (Value Object) yang merepresentasikan data alamat fisik.
 * Digunakan dalam relasi Komposisi (Composition) oleh kelas Member.
 */
class Address
{
    private string $street;
    private string $city;
    private string $province;
    private string $postalCode;

    public function __construct(string $street, string $city, string $province, string $postalCode)
    {
        $this->street = $street;
        $this->city = $city;
        $this->province = $province;
        $this->postalCode = $postalCode;
    }

    public function getStreet(): string
    {
        return $this->street;
    }

    public function getCity(): string
    {
        return $this->city;
    }

    public function getProvince(): string
    {
        return $this->province;
    }

    public function getPostalCode(): string
    {
        return $this->postalCode;
    }

    public function getFullAddress(): string
    {
        return sprintf("%s, %s, %s %s", $this->street, $this->city, $this->province, $this->postalCode);
    }

    public function toArray(): array
    {
        return [
            'street' => $this->street,
            'city' => $this->city,
            'province' => $this->province,
            'postal_code' => $this->postalCode,
            'full_address' => $this->getFullAddress(),
        ];
    }
}
