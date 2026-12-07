<?php

namespace App\Models;

use App\Enums\TransactionStatus;

/**
 * Class DepositTransaction
 * 
 * Memenuhi Syarat 2:
 * 1. INHERITANCE: Turunan dari BaseTransaction.
 * 2. COMPOSITION: Memiliki relasi komposisi dengan koleksi objek WasteDepositDetail.
 */
class DepositTransaction extends BaseTransaction
{
    /** @var WasteDepositDetail[] */
    private array $details = [];
    private float $totalWeightKg;
    private int $totalEcoPoints;

    public function __construct(
        ?int $id,
        string $transactionCode,
        int $memberId,
        float $amount = 0.0,
        float $totalWeightKg = 0.0,
        int $totalEcoPoints = 0,
        TransactionStatus $status = TransactionStatus::COMPLETED,
        string $createdAt = ''
    ) {
        parent::__construct($id, $transactionCode, $memberId, $amount, $status, $createdAt);
        $this->totalWeightKg = $totalWeightKg;
        $this->totalEcoPoints = $totalEcoPoints;
    }

    public function getTransactionType(): string
    {
        return 'SETORAN_SAMPAH';
    }

    /**
     * Menambahkan item sampah ke dalam transaksi setoran (Komposisi).
     */
    public function addDetail(WasteDepositDetail $detail): void
    {
        $this->details[] = $detail;
        $this->amount += $detail->getSubtotal();
        $this->totalWeightKg += $detail->getWeightInKg();
        $this->totalEcoPoints += $detail->getEcoPoints();
    }

    /**
     * @return WasteDepositDetail[]
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    public function setDetails(array $details): void
    {
        $this->details = $details;
    }

    public function getTotalWeightKg(): float
    {
        return $this->totalWeightKg;
    }

    public function getTotalEcoPoints(): int
    {
        return $this->totalEcoPoints;
    }

    /**
     * Menerapkan kredit saldo dan poin ke rekening nasabah.
     */
    public function applyToWallet(Wallet $wallet): void
    {
        $wallet->credit($this->amount, $this->totalEcoPoints);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        $data['total_weight_kg'] = $this->totalWeightKg;
        $data['total_berat'] = $this->totalWeightKg;
        $data['total_eco_points'] = $this->totalEcoPoints;
        $data['total_nilai'] = $this->amount;
        $data['details'] = array_map(fn (WasteDepositDetail $detail) => $detail->toArray(), $this->details);
        $data['detail_setoran'] = $data['details'];
        return $data;
    }
}
