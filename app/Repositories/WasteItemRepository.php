<?php

namespace App\Repositories;

use App\Contracts\WasteItemRepositoryInterface;
use App\Enums\WasteCategory;
use App\Models\WasteItem;
use App\Storage\DatabaseManager;
use PDO;

/**
 * Class WasteItemRepository
 * 
 * Implementasi Repository Pattern untuk persistensi data katalog WasteItem.
 */
class WasteItemRepository implements WasteItemRepositoryInterface
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? DatabaseManager::getConnection();
    }

    public function findById(int $id): ?WasteItem
    {
        $stmt = $this->db->prepare("SELECT * FROM waste_items WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        return $row ? $this->hydrateItem($row) : null;
    }

    /**
     * @return WasteItem[]
     */
    public function getAll(): array
    {
        $stmt = $this->db->query("SELECT * FROM waste_items ORDER BY id ASC");
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = $this->hydrateItem($row);
        }
        return $items;
    }

    /**
     * @return WasteItem[]
     */
    public function getByCategory(WasteCategory $category): array
    {
        $stmt = $this->db->prepare("SELECT * FROM waste_items WHERE category = ? ORDER BY id ASC");
        $stmt->execute([$category->value]);
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = $this->hydrateItem($row);
        }
        return $items;
    }

    /**
     * @return WasteItem[]
     */
    public function getActiveItems(): array
    {
        $stmt = $this->db->query("SELECT * FROM waste_items WHERE is_active = 1 ORDER BY category ASC, name ASC");
        $items = [];
        while ($row = $stmt->fetch()) {
            $items[] = $this->hydrateItem($row);
        }
        return $items;
    }

    public function save(WasteItem $item): WasteItem
    {
        if ($item->getId() !== null) {
            $stmt = $this->db->prepare("
                UPDATE waste_items
                SET name = ?, category = ?, base_price_per_kg = ?, is_active = ?, description = ?, unit = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $item->getName(),
                $item->getCategory()->value,
                $item->getBasePricePerKg(),
                $item->isActive() ? 1 : 0,
                $item->getDescription(),
                $item->getUnit(),
                $item->getId(),
            ]);
        } else {
            $stmt = $this->db->prepare("
                INSERT INTO waste_items (name, category, base_price_per_kg, is_active, description, unit)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $item->getName(),
                $item->getCategory()->value,
                $item->getBasePricePerKg(),
                $item->isActive() ? 1 : 0,
                $item->getDescription(),
                $item->getUnit(),
            ]);
            $item->setId((int) $this->db->lastInsertId());
        }

        return $item;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare("DELETE FROM waste_items WHERE id = ?");
        return $stmt->execute([$id]);
    }

    private function hydrateItem(array $row): WasteItem
    {
        return new WasteItem(
            (int) $row['id'],
            $row['name'],
            WasteCategory::from($row['category']),
            (float) $row['base_price_per_kg'],
            (bool) $row['is_active'],
            $row['description'] ?? '',
            $row['unit'] ?? 'kg'
        );
    }
}
