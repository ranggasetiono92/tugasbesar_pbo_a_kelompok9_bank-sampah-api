<?php

namespace App\Contracts;

use App\Models\Member;

/**
 * Interface MemberRepositoryInterface
 * 
 * Kontrak abstraksi data store untuk entitas Member (Nasabah).
 * Mendukung operasi CRUD lengkap (Create, Read, Update, Delete).
 * Bagian dari penerapan Repository Pattern (Syarat 6).
 */
interface MemberRepositoryInterface
{
    // READ
    public function findById(int $id): ?Member;
    public function findByMemberNumber(string $memberNumber): ?Member;
    public function findByEmail(string $email): ?Member;
    /** @return Member[] */
    public function getAll(): array;

    // CREATE
    public function save(Member $member): Member;

    // UPDATE
    public function update(Member $member): Member;
    public function updateWallet(int $memberId, float $newBalance, int $newEcoPoints): bool;

    // DELETE
    public function delete(int $id): bool;
}
