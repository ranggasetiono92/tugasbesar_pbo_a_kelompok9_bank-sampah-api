<?php

namespace App\Models;

use App\Enums\TransactionStatus;

/**
 * Abstract Class BaseTransaction
 * 
 * Memenuhi Syarat 2 (Inheritance): Superclass transaksi keuangan bank sampah.
 * Memisahkan tanggung jawab umum data transaksi dari transaksi penyetoran maupun penarikan.
 */
abstract class BaseTransaction
{
    protected ?int $id;
    protected string $transactionCode;
    protected int $memberId;
    protected float $amount;
    protected TransactionStatus $status;
    protected string $createdAt;

    public function __construct(
        ?int $id,
        string $transactionCode,
        int $memberId,
        float $amount,
        TransactionStatus $status = TransactionStatus::PENDING,
        string $createdAt = ''
    ) {
        $this->id = $id;
        $this->transactionCode = $transactionCode;
        $this->memberId = $memberId;
        $this->amount = $amount;
        $this->status = $status;
        $this->createdAt = $createdAt ?: date('Y-m-d H:i:s');
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getTransactionCode(): string
    {
        return $this->transactionCode;
    }

    public function getMemberId(): int
    {
        return $this->memberId;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function getStatus(): TransactionStatus
    {
        return $this->status;
    }

    public function setStatus(TransactionStatus $status): void
    {
        $this->status = $status;
    }

    public function getCreatedAt(): string
    {
        return $this->createdAt;
    }

    /**
     * Method abstrak untuk mengidentifikasi tipe spesifik transaksi (Polymorphism).
     */
    abstract public function getTransactionType(): string;

    /**
     * Method abstrak untuk menerapkan mutasi pada Wallet nasabah.
     */
    abstract public function applyToWallet(Wallet $wallet): void;

    /**
     * Representasi array dasar untuk output JSON.
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'transaction_code' => $this->transactionCode,
            'type' => $this->getTransactionType(),
            'member_id' => $this->memberId,
            'nasabah_id' => $this->memberId,
            'amount' => $this->amount,
            'jumlah' => $this->amount,
            'formatted_amount' => 'Rp ' . number_format($this->amount, 2, ',', '.'),
            'status' => $this->status->value,
            'status_label' => $this->status->getLabel(),
            'created_at' => $this->createdAt,
            'tanggal' => $this->createdAt,
        ];
    }
}
