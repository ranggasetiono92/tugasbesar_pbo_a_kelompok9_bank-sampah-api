<?php

namespace App\Models;

use App\Enums\TransactionStatus;

/**
 * Class WithdrawalTransaction
 * 
 * Memenuhi Syarat 2 (Inheritance): Turunan dari BaseTransaction.
 * Menangani transaksi penarikan saldo tunai atau transfer rekening oleh nasabah.
 */
class WithdrawalTransaction extends BaseTransaction
{
    private string $withdrawalMethod; // 'CASH' atau 'BANK_TRANSFER'
    private ?string $bankName;
    private ?string $accountNumber;
    private ?string $notes;

    public function __construct(
        ?int $id,
        string $transactionCode,
        int $memberId,
        float $amount,
        string $withdrawalMethod = 'CASH',
        ?string $bankName = null,
        ?string $accountNumber = null,
        ?string $notes = null,
        TransactionStatus $status = TransactionStatus::COMPLETED,
        string $createdAt = ''
    ) {
        parent::__construct($id, $transactionCode, $memberId, $amount, $status, $createdAt);
        $this->withdrawalMethod = $withdrawalMethod;
        $this->bankName = $bankName;
        $this->accountNumber = $accountNumber;
        $this->notes = $notes;
    }

    public function getTransactionType(): string
    {
        return 'PENARIKAN_SALDO';
    }

    public function getWithdrawalMethod(): string
    {
        return $this->withdrawalMethod;
    }

    public function getBankName(): ?string
    {
        return $this->bankName;
    }

    public function getAccountNumber(): ?string
    {
        return $this->accountNumber;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    /**
     * Menerapkan debet saldo pada rekening nasabah.
     */
    public function applyToWallet(Wallet $wallet): void
    {
        $wallet->debit($this->amount);
    }

    public function toArray(): array
    {
        $data = parent::toArray();
        $data['withdrawal_method'] = $this->withdrawalMethod;
        $data['bank_name'] = $this->bankName;
        $data['account_number'] = $this->accountNumber;
        $data['notes'] = $this->notes;
        return $data;
    }
}
