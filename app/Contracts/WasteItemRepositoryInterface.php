<?php

namespace App\Contracts;

use App\Enums\WasteCategory;
use App\Models\WasteItem;

/**
 * Interface WasteItemRepositoryInterface
 * 
 * Kontrak abstraksi data store untuk katalog WasteItem.
 * Mendukung operasi CRUD lengkap (Create, Read, Update, Delete).
 * Bagian dari penerapan Repository Pattern (Syarat 6).
 */
interface WasteItemRepositoryInterface
{
    // READ
    public function findById(int $id): ?WasteItem;
    /** @return WasteItem[] */
    public function getAll(): array;
    /** @return WasteItem[] */
    public function getByCategory(WasteCategory $category): array;
    /** @return WasteItem[] */
    public function getActiveItems(): array;

    // CREATE & UPDATE
    public function save(WasteItem $item): WasteItem;

    // DELETE
    public function delete(int $id): bool;
}
