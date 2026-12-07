<?php

namespace App\Models;

/**
 * Abstract Class Person
 * 
 * Memenuhi Syarat 2 (Inheritance): Berfungsi sebagai superclass / kelas induk dalam hierarki pewarisan.
 * Menyimpan atribut identitas dasar manusia (Single Responsibility: Mengelola data identitas entitas orang).
 */
abstract class Person
{
    protected ?int $id;
    protected string $name;
    protected string $email;
    protected string $phoneNumber;

    public function __construct(?int $id, string $name, string $email, string $phoneNumber)
    {
        $this->id = $id;
        $this->name = $name;
        $this->email = $email;
        $this->phoneNumber = $phoneNumber;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPhoneNumber(): string
    {
        return $this->phoneNumber;
    }

    public function setPhoneNumber(string $phoneNumber): void
    {
        $this->phoneNumber = $phoneNumber;
    }

    /**
     * Mendapatkan format ringkasan kontak identitas.
     */
    public function getFormattedContact(): string
    {
        return sprintf("%s (%s | %s)", $this->name, $this->email, $this->phoneNumber);
    }

    /**
     * Method abstrak yang wajib di-override oleh kelas turunan untuk mendefinisikan peran spesifik.
     */
    abstract public function getRoleName(): string;
}
