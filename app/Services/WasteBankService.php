<?php

namespace App\Services;

use App\Contracts\MemberRepositoryInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Contracts\WasteItemRepositoryInterface;
use App\Contracts\WastePricingCalculatorInterface;
use App\Enums\TransactionStatus;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWasteWeightException;
use App\Exceptions\WasteItemInactiveException;
use App\Models\Address;
use App\Models\DepositTransaction;
use App\Models\Member;
use App\Models\WasteDepositDetail;
use App\Models\WithdrawalTransaction;
use InvalidArgumentException;
use RuntimeException;

/**
 * Class WasteBankService
 * 
 * Memenuhi Syarat 6: Menerapkan Dependency Injection via Constructor untuk Repository dan Service.
 * Pusat logika bisnis (Business Logic Layer) operasional bank sampah.
 */
class WasteBankService
{
    private MemberRepositoryInterface $memberRepo;
    private WasteItemRepositoryInterface $wasteItemRepo;
    private TransactionRepositoryInterface $transactionRepo;
    private WastePricingCalculatorInterface $pricingCalculator;

    /**
     * Dependency Injection via Constructor (Syarat 6).
     */
    public function __construct(
        MemberRepositoryInterface $memberRepo,
        WasteItemRepositoryInterface $wasteItemRepo,
        TransactionRepositoryInterface $transactionRepo,
        WastePricingCalculatorInterface $pricingCalculator
    ) {
        $this->memberRepo = $memberRepo;
        $this->wasteItemRepo = $wasteItemRepo;
        $this->transactionRepo = $transactionRepo;
        $this->pricingCalculator = $pricingCalculator;
    }

    /**
     * Memungkinkan pergantian strategi kalkulator harga secara dinamis (Strategy Pattern).
     */
    public function setPricingCalculator(WastePricingCalculatorInterface $pricingCalculator): void
    {
        $this->pricingCalculator = $pricingCalculator;
    }

    public function getPricingCalculator(): WastePricingCalculatorInterface
    {
        return $this->pricingCalculator;
    }

    /**
     * Memproses Penyetoran Sampah oleh Nasabah.
     * 
     * @param int $memberId ID Nasabah
     * @param array $items Array berformat [['waste_item_id' => 1, 'weight_kg' => 2.5], ...]
     * @return DepositTransaction
     * 
     * @throws RuntimeException Jika nasabah tidak ditemukan
     * @throws WasteItemInactiveException Jika jenis sampah tidak aktif
     * @throws InvalidWasteWeightException Jika berat sampah di bawah batas minimum
     */
    public function depositWaste(int $memberId, array $items): DepositTransaction
    {
        $member = $this->memberRepo->findById($memberId);
        if ($member === null) {
            throw new RuntimeException("Nasabah dengan ID {$memberId} tidak ditemukan dalam sistem.");
        }

        if (empty($items)) {
            throw new InvalidArgumentException("Daftar item sampah yang disetorkan tidak boleh kosong.");
        }

        $transactionCode = 'TRX-DEP-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $deposit = new DepositTransaction(null, $transactionCode, $memberId);

        foreach ($items as $itemData) {
            $itemId = (int) ($itemData['waste_item_id'] ?? 0);
            $weight = (float) ($itemData['weight_kg'] ?? 0.0);

            $wasteItem = $this->wasteItemRepo->findById($itemId);
            if ($wasteItem === null) {
                throw new RuntimeException("Katalog sampah dengan ID {$itemId} tidak ditemukan.");
            }

            // Validasi 1: Periksa apakah sampah aktif (Custom Exception 3)
            if (!$wasteItem->isActive()) {
                throw new WasteItemInactiveException(
                    $wasteItem->getId(),
                    $wasteItem->getName(),
                    $wasteItem->getDescription() ?: "Jenis sampah ini dinonaktifkan sementara oleh pengelola bank sampah."
                );
            }

            // Validasi 2: Periksa batas berat via Behavioral Enum (Custom Exception 2)
            $category = $wasteItem->getCategory();
            $category->validateWeight($weight);

            $pricePerKg = $wasteItem->getBasePricePerKg();
            $subtotal = round($weight * $pricePerKg, 2);

            // Hitung Eco-Points via Behavioral Enum (Syarat 4)
            $ecoPoints = $category->calculateEcoPoints($weight);

            $detail = new WasteDepositDetail(
                null,
                null,
                $wasteItem,
                $weight,
                $pricePerKg,
                $subtotal,
                $ecoPoints
            );

            // Komposisi: tambahkan ke transaksi
            $deposit->addDetail($detail);
        }

        // Terapkan mutasi ke Wallet Member (Composition)
        $deposit->applyToWallet($member->getWallet());

        // Simpan transaksi dan update rekening nasabah via Repository
        $savedDeposit = $this->transactionRepo->saveDeposit($deposit);

        return $savedDeposit;
    }

    /**
     * Memproses Penarikan Saldo oleh Nasabah.
     * 
     * @param int $memberId ID Nasabah
     * @param float $amount Nominal rupiah penarikan
     * @param string $method Metode penarikan: 'CASH' atau 'BANK_TRANSFER'
     * @param string|null $bankName Nama bank jika transfer
     * @param string|null $accountNumber Nomor rekening jika transfer
     * @param string|null $notes Catatan tambahan
     * @return WithdrawalTransaction
     * 
     * @throws RuntimeException Jika nasabah tidak ditemukan
     * @throws InsufficientBalanceException Jika saldo tidak mencukupi (Custom Exception 1)
     */
    public function withdrawFunds(
        int $memberId,
        float $amount,
        string $method = 'CASH',
        ?string $bankName = null,
        ?string $accountNumber = null,
        ?string $notes = null
    ): WithdrawalTransaction {
        $member = $this->memberRepo->findById($memberId);
        if ($member === null) {
            throw new RuntimeException("Nasabah dengan ID {$memberId} tidak ditemukan dalam sistem.");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException("Nominal penarikan harus lebih besar dari Rp 0.");
        }

        // Kurangi saldo melalui method delegasi komposisi (melempar InsufficientBalanceException jika saldo kurang)
        $member->withdrawFunds($amount);

        $transactionCode = 'TRX-WTH-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5));
        $withdrawal = new WithdrawalTransaction(
            null,
            $transactionCode,
            $memberId,
            $amount,
            strtoupper($method),
            $bankName,
            $accountNumber,
            $notes,
            TransactionStatus::COMPLETED
        );

        // Simpan transaksi dan perbarui saldo di database
        $savedWithdrawal = $this->transactionRepo->saveWithdrawal($withdrawal);

        return $savedWithdrawal;
    }

    public function requestWithdrawal(
        int $memberId,
        float $amount,
        string $method = 'CASH',
        ?string $bankName = null,
        ?string $accountNumber = null,
        ?string $notes = null
    ): WithdrawalTransaction {
        $member = $this->memberRepo->findById($memberId);
        if ($member === null) {
            throw new RuntimeException("Nasabah dengan ID {$memberId} tidak ditemukan dalam sistem.");
        }

        if ($amount <= 0) {
            throw new InvalidArgumentException('Nominal penarikan harus lebih besar dari Rp 0.');
        }
        if ($member->getWallet()->getBalance() < $amount) {
            throw new InsufficientBalanceException(
                $memberId,
                $member->getWallet()->getBalance(),
                $amount
            );
        }

        $method = strtoupper($method);
        if (!in_array($method, ['CASH', 'BANK_TRANSFER'], true)) {
            throw new InvalidArgumentException('Metode penarikan harus CASH atau BANK_TRANSFER.');
        }

        $withdrawal = new WithdrawalTransaction(
            null,
            'TRX-WTH-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -5)),
            $memberId,
            $amount,
            $method,
            $bankName,
            $accountNumber,
            $notes,
            TransactionStatus::PENDING
        );

        return $this->transactionRepo->saveWithdrawal($withdrawal);
    }

    public function updateWithdrawalStatus(int $id, TransactionStatus $status): WithdrawalTransaction
    {
        if (!in_array($status, [TransactionStatus::APPROVED, TransactionStatus::DENIED], true)) {
            throw new InvalidArgumentException('Status penarikan harus disetujui atau ditolak.');
        }

        $transaction = $this->transactionRepo->findById($id);
        if (!$transaction instanceof WithdrawalTransaction) {
            throw new RuntimeException("Penarikan dengan ID {$id} tidak ditemukan.");
        }

        if ($transaction->getStatus() !== TransactionStatus::PENDING) {
            throw new InvalidArgumentException('Status penarikan hanya dapat diubah saat masih pending.');
        }

        if ($status === TransactionStatus::APPROVED) {
            $member = $this->memberRepo->findById($transaction->getMemberId());
            if ($member === null) {
                throw new RuntimeException('Nasabah untuk penarikan ini tidak ditemukan.');
            }

            $member->withdrawFunds($transaction->getAmount());
        }

        $transaction->setStatus($status);

        return $this->transactionRepo->updateWithdrawalStatus($transaction);
    }

    /**
     * Mendaftarkan nasabah baru.
     */
    public function registerMember(
        string $name,
        string $email,
        string $phoneNumber,
        string $street,
        string $city,
        string $province,
        string $postalCode
    ): Member {
        $existing = $this->memberRepo->findByEmail($email);
        if ($existing !== null) {
            throw new InvalidArgumentException("Email '{$email}' sudah terdaftar sebagai nasabah.");
        }

        $memberNumber = 'BS-' . date('Y') . '-' . sprintf("%04d", rand(100, 9999));
        $address = new Address($street, $city, $province, $postalCode);

        $member = new Member(
            null,
            $name,
            $email,
            $phoneNumber,
            $memberNumber,
            $address,
            null,
            date('Y-m-d H:i:s'),
            'active'
        );

        return $this->memberRepo->save($member);
    }

    /**
     * Memperbarui data nasabah (Update Member).
     */
    public function updateMember(int $id, array $data): Member
    {
        $member = $this->memberRepo->findById($id);
        if ($member === null) {
            throw new RuntimeException("Nasabah dengan ID {$id} tidak ditemukan.");
        }

        if (isset($data['name'])) {
            $member->setName($data['name']);
        }
        if (isset($data['email'])) {
            // Jika email diubah, pastikan tidak duplikat dengan member lain
            if ($data['email'] !== $member->getEmail()) {
                $existing = $this->memberRepo->findByEmail($data['email']);
                if ($existing !== null && $existing->getId() !== $id) {
                    throw new InvalidArgumentException("Email '{$data['email']}' sudah digunakan nasabah lain.");
                }
            }
            $member->setEmail($data['email']);
        }
        if (isset($data['phone_number'])) {
            $member->setPhoneNumber($data['phone_number']);
        }
        if (isset($data['status'])) {
            $member->setStatus($data['status']);
        }

        // Perbarui data alamat jika ada
        $currentAddr = $member->getAddress();
        $street = $data['street'] ?? $currentAddr->getStreet();
        $city = $data['city'] ?? $currentAddr->getCity();
        $province = $data['province'] ?? $currentAddr->getProvince();
        $postalCode = $data['postal_code'] ?? $currentAddr->getPostalCode();

        $member->setAddress(new Address($street, $city, $province, $postalCode));

        return $this->memberRepo->update($member);
    }

    /**
     * Menghapus data nasabah (Delete Member).
     */
    public function deleteMember(int $id): bool
    {
        $member = $this->memberRepo->findById($id);
        if ($member === null) {
            throw new RuntimeException("Nasabah dengan ID {$id} tidak ditemukan.");
        }

        return $this->memberRepo->delete($id);
    }

    /**
     * Menambahkan jenis sampah baru ke katalog (Create WasteItem).
     */
    public function createWasteItem(string $name, string $categoryStr, float $basePrice, string $description = ''): \App\Models\WasteItem
    {
        $category = \App\Enums\WasteCategory::from(strtolower($categoryStr));
        if ($basePrice <= 0) {
            throw new InvalidArgumentException("Harga dasar per kg harus lebih besar dari Rp 0.");
        }

        $item = new \App\Models\WasteItem(null, $name, $category, $basePrice, true, $description);
        return $this->wasteItemRepo->save($item);
    }

    /**
     * Memperbarui informasi jenis sampah pada katalog (Update WasteItem).
     */
    public function updateWasteItem(int $id, array $data): \App\Models\WasteItem
    {
        $item = $this->wasteItemRepo->findById($id);
        if ($item === null) {
            throw new RuntimeException("Katalog sampah dengan ID {$id} tidak ditemukan.");
        }

        $name = $data['name'] ?? $item->getName();
        $category = isset($data['category']) 
            ? \App\Enums\WasteCategory::from(strtolower($data['category'])) 
            : $item->getCategory();
        $basePrice = isset($data['base_price_per_kg']) 
            ? (float) $data['base_price_per_kg'] 
            : $item->getBasePricePerKg();
        $isActive = isset($data['is_active']) 
            ? (bool) $data['is_active'] 
            : $item->isActive();
        $description = $data['description'] ?? $item->getDescription();

        $updatedItem = new \App\Models\WasteItem($id, $name, $category, $basePrice, $isActive, $description);
        return $this->wasteItemRepo->save($updatedItem);
    }

    /**
     * Menghapus jenis sampah dari katalog (Delete WasteItem).
     */
    public function deleteWasteItem(int $id): bool
    {
        $item = $this->wasteItemRepo->findById($id);
        if ($item === null) {
            throw new RuntimeException("Katalog sampah dengan ID {$id} tidak ditemukan.");
        }

        return $this->wasteItemRepo->delete($id);
    }
}
