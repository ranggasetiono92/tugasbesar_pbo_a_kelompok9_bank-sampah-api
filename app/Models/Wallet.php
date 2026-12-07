<?php

namespace App\Models;

use App\Exceptions\InsufficientBalanceException;

/**
 * Class Wallet (Dompet / Rekening Nasabah)
 * 
 * Memenuhi Syarat 2 (Composition): Dimiliki secara eksklusif oleh Member.
 * Bertanggung jawab mengelola saldo rupiah (balance) dan poin lingkungan (eco-points).
 */
class Wallet
{
    private ?int $id;
    private int $memberId;
    private float $balance;
    private int $ecoPoints;

    public function __construct(?int $id, int $memberId, float $balance = 0.0, int $ecoPoints = 0)
    {
        $this->id = $id;
        $this->memberId = $memberId;
        $this->balance = max(0.0, $balance);
        $this->ecoPoints = max(0, $ecoPoints);
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getMemberId(): int
    {
        return $this->memberId;
    }

    public function getBalance(): float
    {
        return $this->balance;
    }

    public function getEcoPoints(): int
    {
        return $this->ecoPoints;
    }

    /**
     * Menambahkan saldo dan poin lingkungan (misalnya saat setor sampah berhasil).
     */
    public function credit(float $amount, int $points = 0): void
    {
        if ($amount > 0) {
            $this->balance += $amount;
        }
        if ($points > 0) {
            $this->ecoPoints += $points;
        }
    }

    /**
     * Mengurangi saldo (misalnya saat penarikan tunai).
     * 
     * @throws InsufficientBalanceException Jika saldo tidak mencukupi
     */
    public function debit(float $amount): void
    {
        if ($amount <= 0) {
            throw new \InvalidArgumentException("Nominal penarikan harus lebih dari 0.");
        }

        if ($this->balance < $amount) {
            throw new InsufficientBalanceException($this->memberId, $this->balance, $amount);
        }

        $this->balance -= $amount;
    }

    public function toArray(): array
    {
        return [
            'wallet_id' => $this->id,
            'balance' => $this->balance,
            'formatted_balance' => 'Rp ' . number_format($this->balance, 2, ',', '.'),
            'eco_points' => $this->ecoPoints,
        ];
    }
}
