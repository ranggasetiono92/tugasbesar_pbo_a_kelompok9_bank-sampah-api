<?php

namespace App\Exceptions;

use Exception;

/**
 * Custom Exception: InsufficientBalanceException
 * 
 * Memenuhi Syarat 5: Mampu menyimpan dan membawa data spesifik error.
 * Dilempar ketika saldo nasabah tidak mencukupi untuk melakukan penarikan dana.
 */
class InsufficientBalanceException extends Exception
{
    private int $memberId;
    private float $currentBalance;
    private float $requestedAmount;

    public function __construct(
        int $memberId,
        float $currentBalance,
        float $requestedAmount,
        string $message = "Saldo nasabah tidak mencukupi untuk penarikan."
    ) {
        $this->memberId = $memberId;
        $this->currentBalance = $currentBalance;
        $this->requestedAmount = $requestedAmount;

        $detailedMessage = sprintf(
            "%s (ID Nasabah: %d, Saldo Saat Ini: Rp %.2f, Permintaan Penarikan: Rp %.2f, Kekurangan: Rp %.2f)",
            $message,
            $memberId,
            $currentBalance,
            $requestedAmount,
            $requestedAmount - $currentBalance
        );

        parent::__construct($detailedMessage, 422);
    }

    public function getMemberId(): int
    {
        return $this->memberId;
    }

    public function getCurrentBalance(): float
    {
        return $this->currentBalance;
    }

    public function getRequestedAmount(): float
    {
        return $this->requestedAmount;
    }

    public function getDeficit(): float
    {
        return $this->requestedAmount - $this->currentBalance;
    }

    /**
     * Mengembalikan data spesifik error dalam format array untuk respons JSON API.
     */
    public function getContextData(): array
    {
        return [
            'error_type' => 'INSUFFICIENT_BALANCE',
            'member_id' => $this->memberId,
            'current_balance' => $this->currentBalance,
            'requested_amount' => $this->requestedAmount,
            'deficit_amount' => $this->getDeficit(),
            'suggestion' => 'Pastikan saldo nasabah mencukupi sebelum melakukan penarikan.',
        ];
    }
}
