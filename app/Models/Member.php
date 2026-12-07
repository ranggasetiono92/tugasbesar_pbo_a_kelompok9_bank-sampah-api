<?php

namespace App\Models;

/**
 * Class Member (Nasabah Bank Sampah)
 * 
 * Memenuhi Syarat 2:
 * 1. INHERITANCE: Mewarisi (extends) kelas abstrak Person.
 * 2. COMPOSITION: Memiliki relasi komposisi (has-a) terhadap kelas Wallet dan Address.
 */
class Member extends Person
{
    private string $memberNumber;
    private string $joinedDate;
    private string $status;

    // Relasi Komposisi (Composition): Member memiliki Wallet dan Address
    private Wallet $wallet;
    private Address $address;

    public function __construct(
        ?int $id,
        string $name,
        string $email,
        string $phoneNumber,
        string $memberNumber,
        Address $address,
        ?Wallet $wallet = null,
        string $joinedDate = '',
        string $status = 'active'
    ) {
        // Memanggil konstruktor superclass Person (Inheritance)
        parent::__construct($id, $name, $email, $phoneNumber);

        $this->memberNumber = $memberNumber;
        $this->address = $address;
        $this->joinedDate = $joinedDate ?: date('Y-m-d H:i:s');
        $this->status = $status;

        // Inisialisasi Wallet sebagai bagian mutlak dari Member (Composition)
        $this->wallet = $wallet ?? new Wallet(null, $id ?? 0, 0.0, 0);
    }

    /**
     * Implementasi method abstrak dari superclass Person (Polymorphism & Inheritance).
     */
    public function getRoleName(): string
    {
        return "Nasabah Bank Sampah";
    }

    public function getMemberNumber(): string
    {
        return $this->memberNumber;
    }

    public function setMemberNumber(string $memberNumber): void
    {
        $this->memberNumber = $memberNumber;
    }

    public function getJoinedDate(): string
    {
        return $this->joinedDate;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $this->status = $status;
    }

    // Akses ke Komponen Komposisi (Composition getters)
    public function getWallet(): Wallet
    {
        return $this->wallet;
    }

    public function getAddress(): Address
    {
        return $this->address;
    }

    public function setAddress(Address $address): void
    {
        $this->address = $address;
    }

    /**
     * Delegasi operasi keuangan ke komponen Wallet (Composition Delegation).
     */
    public function depositReward(float $amount, int $ecoPoints = 0): void
    {
        $this->wallet->credit($amount, $ecoPoints);
    }

    public function withdrawFunds(float $amount): void
    {
        $this->wallet->debit($amount);
    }

    public function toArray(): array
    {
        $balance = $this->wallet->getBalance();

        return [
            'id' => $this->id,
            'member_number' => $this->memberNumber,
            'name' => $this->name,
            'nama' => $this->name,
            'email' => $this->email,
            'phone_number' => $this->phoneNumber,
            'no_hp' => $this->phoneNumber,
            'alamat' => $this->address->getStreet(),
            'saldo' => $balance,
            'role' => $this->getRoleName(),
            'status' => $this->status,
            'joined_date' => $this->joinedDate,
            'tgl_daftar' => $this->joinedDate,
            'address' => $this->address->toArray(),
            'wallet' => $this->wallet->toArray(),
        ];
    }
}
