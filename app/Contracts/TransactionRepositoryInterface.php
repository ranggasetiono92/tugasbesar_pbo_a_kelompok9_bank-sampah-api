<?php

namespace App\Contracts;

use App\Models\BaseTransaction;
use App\Models\DepositTransaction;
use App\Models\WithdrawalTransaction;

/**
 * Interface TransactionRepositoryInterface
 * 
 * Kontrak abstraksi data store untuk riwayat transaksi bank sampah.
 * Bagian dari penerapan Repository Pattern (Syarat 6).
 */
interface TransactionRepositoryInterface
{
    public function findById(int $id): ?BaseTransaction;
    public function findByCode(string $code): ?BaseTransaction;
    /** @return BaseTransaction[] */
    public function getByMemberId(int $memberId): array;
    /** @return BaseTransaction[] */
    public function getAll(): array;
    public function saveDeposit(DepositTransaction $deposit): DepositTransaction;
    public function saveWithdrawal(WithdrawalTransaction $withdrawal): WithdrawalTransaction;
    public function updateWithdrawalStatus(WithdrawalTransaction $withdrawal): WithdrawalTransaction;
}
