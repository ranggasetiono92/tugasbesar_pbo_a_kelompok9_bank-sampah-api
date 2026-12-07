<?php

namespace App\Repositories;

use App\Contracts\MemberRepositoryInterface;
use App\Models\Address;
use App\Models\Member;
use App\Models\Wallet;
use App\Storage\DatabaseManager;
use PDO;

/**
 * Class MemberRepository
 * 
 * Implementasi Repository Pattern untuk persistensi data Member (Nasabah).
 * Menggunakan SQLite PDO melalui DatabaseManager.
 */
class MemberRepository implements MemberRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseManager::getConnection();
    }

    public function findById(int $id): ?Member
    {
        $stmt = $this->db->prepare("
            SELECT m.*, a.street, a.city, a.province, a.postal_code,
                   w.id as wallet_id, w.balance, w.eco_points
            FROM members m
            JOIN addresses a ON m.address_id = a.id
            LEFT JOIN wallets w ON m.id = w.member_id
            WHERE m.id = ?
        ");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateMember($row) : null;
    }

    public function findByMemberNumber(string $memberNumber): ?Member
    {
        $stmt = $this->db->prepare("
            SELECT m.*, a.street, a.city, a.province, a.postal_code,
                   w.id as wallet_id, w.balance, w.eco_points
            FROM members m
            JOIN addresses a ON m.address_id = a.id
            LEFT JOIN wallets w ON m.id = w.member_id
            WHERE m.member_number = ?
        ");
        $stmt->execute([$memberNumber]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateMember($row) : null;
    }

    public function findByEmail(string $email): ?Member
    {
        $stmt = $this->db->prepare("
            SELECT m.*, a.street, a.city, a.province, a.postal_code,
                   w.id as wallet_id, w.balance, w.eco_points
            FROM members m
            JOIN addresses a ON m.address_id = a.id
            LEFT JOIN wallets w ON m.id = w.member_id
            WHERE m.email = ?
        ");
        $stmt->execute([$email]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateMember($row) : null;
    }

    /**
     * @return Member[]
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("
            SELECT m.*, a.street, a.city, a.province, a.postal_code,
                   w.id as wallet_id, w.balance, w.eco_points
            FROM members m
            JOIN addresses a ON m.address_id = a.id
            LEFT JOIN wallets w ON m.id = w.member_id
            ORDER BY m.id ASC
        ");

        $members = [];
        while ($row = $stmt->fetch()) {
            $members[] = $this->hydrateMember($row);
        }
        return $members;
    }

    public function save(Member $member): Member
    {
        $this->db->beginTransaction();
        try {
            // 1. Simpan Address
            $addr = $member->getAddress();
            $stmtAddr = $this->db->prepare("
                INSERT INTO addresses (street, city, province, postal_code)
                VALUES (?, ?, ?, ?)
            ");
            $stmtAddr->execute([
                $addr->getStreet(),
                $addr->getCity(),
                $addr->getProvince(),
                $addr->getPostalCode(),
            ]);
            $addressId = (int) $this->db->lastInsertId();

            // 2. Simpan Member
            $stmtMem = $this->db->prepare("
                INSERT INTO members (member_number, name, email, phone_number, address_id, joined_date, status)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            $stmtMem->execute([
                $member->getMemberNumber(),
                $member->getName(),
                $member->getEmail(),
                $member->getPhoneNumber(),
                $addressId,
                $member->getJoinedDate(),
                $member->getStatus(),
            ]);
            $memberId = (int) $this->db->lastInsertId();
            $member->setId($memberId);

            // 3. Simpan Wallet
            $wallet = $member->getWallet();
            $now = date('Y-m-d H:i:s');
            $stmtWal = $this->db->prepare("
                INSERT INTO wallets (member_id, balance, eco_points, updated_at)
                VALUES (?, ?, ?, ?)
            ");
            $stmtWal->execute([
                $memberId,
                $wallet->getBalance(),
                $wallet->getEcoPoints(),
                $now,
            ]);
            $walletId = (int) $this->db->lastInsertId();
            $wallet->setId($walletId);

            $this->db->commit();
            return $member;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function update(Member $member): Member
    {
        $this->db->beginTransaction();
        try {
            // Update data member
            $stmtMem = $this->db->prepare("
                UPDATE members
                SET name = ?, email = ?, phone_number = ?, status = ?
                WHERE id = ?
            ");
            $stmtMem->execute([
                $member->getName(),
                $member->getEmail(),
                $member->getPhoneNumber(),
                $member->getStatus(),
                $member->getId(),
            ]);

            // Update address
            $addr = $member->getAddress();
            $stmtAddr = $this->db->prepare("
                UPDATE addresses
                SET street = ?, city = ?, province = ?, postal_code = ?
                WHERE id = (SELECT address_id FROM members WHERE id = ?)
            ");
            $stmtAddr->execute([
                $addr->getStreet(),
                $addr->getCity(),
                $addr->getProvince(),
                $addr->getPostalCode(),
                $member->getId(),
            ]);

            $this->db->commit();
            return $member;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function delete(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            // Dapatkan address_id sebelum menghapus member
            $stmtAddr = $this->db->prepare("SELECT address_id FROM members WHERE id = ?");
            $stmtAddr->execute([$id]);
            $addressId = $stmtAddr->fetchColumn();

            // Hapus wallets terkait
            $stmtWal = $this->db->prepare("DELETE FROM wallets WHERE member_id = ?");
            $stmtWal->execute([$id]);

            // Hapus transactions & details terkait jika ada
            $stmtTrxIds = $this->db->prepare("SELECT id FROM transactions WHERE member_id = ?");
            $stmtTrxIds->execute([$id]);
            $trxIds = $stmtTrxIds->fetchAll(PDO::FETCH_COLUMN);

            if (!empty($trxIds)) {
                $inQuery = implode(',', array_fill(0, count($trxIds), '?'));
                $stmtDet = $this->db->prepare("DELETE FROM transaction_details WHERE transaction_id IN ($inQuery)");
                $stmtDet->execute($trxIds);

                $stmtTrx = $this->db->prepare("DELETE FROM transactions WHERE member_id = ?");
                $stmtTrx->execute([$id]);
            }

            // Hapus member
            $stmtMem = $this->db->prepare("DELETE FROM members WHERE id = ?");
            $stmtMem->execute([$id]);

            // Hapus address
            if ($addressId) {
                $stmtDelAddr = $this->db->prepare("DELETE FROM addresses WHERE id = ?");
                $stmtDelAddr->execute([$addressId]);
            }

            $this->db->commit();
            return true;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function updateWallet(int $memberId, float $newBalance, int $newEcoPoints): bool
    {
        $stmt = $this->db->prepare("
            UPDATE wallets
            SET balance = ?, eco_points = ?, updated_at = ?
            WHERE member_id = ?
        ");
        return $stmt->execute([$newBalance, $newEcoPoints, date('Y-m-d H:i:s'), $memberId]);
    }

    private function hydrateMember(array $row): Member
    {
        $address = new Address(
            $row['street'],
            $row['city'],
            $row['province'],
            $row['postal_code']
        );

        $wallet = new Wallet(
            isset($row['wallet_id']) ? (int) $row['wallet_id'] : null,
            (int) $row['id'],
            (float) ($row['balance'] ?? 0.0),
            (int) ($row['eco_points'] ?? 0)
        );

        return new Member(
            (int) $row['id'],
            $row['name'],
            $row['email'],
            $row['phone_number'],
            $row['member_number'],
            $address,
            $wallet,
            $row['joined_date'],
            $row['status']
        );
    }
}
