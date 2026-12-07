<?php

namespace App\Models;

use App\Enums\WasteCategory;

/**
 * Class WasteItem (Master Data Sampah)
 * 
 * Mengelola informasi katalog sampah yang diterima oleh bank sampah.
 */
class WasteItem
{
    private ?int $id;
    private string $name;
    private WasteCategory $category;
    private float $basePricePerKg;
    private bool $isActive;
    private string $description;
    private string $unit;

    public function __construct(
        ?int $id,
        string $name,
        WasteCategory $category,
        float $basePricePerKg,
        bool $isActive = true,
        string $description = '',
        string $unit = 'kg'
    ) {
        $this->id = $id;
        $this->name = $name;
        $this->category = $category;
        $this->basePricePerKg = max(0.0, $basePricePerKg);
        $this->isActive = $isActive;
        $this->description = $description;
        $this->unit = $unit;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getCategory(): WasteCategory
    {
        return $this->category;
    }

    public function getBasePricePerKg(): float
    {
        return $this->basePricePerKg;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getUnit(): string
    {
        return $this->unit;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'nama' => $this->name,
            'unit' => $this->unit,
            'satuan' => $this->unit,
            'category_code' => $this->category->value,
            'category_label' => $this->category->getLabel(),
            'base_price_per_kg' => $this->basePricePerKg,
            'harga_per_kg' => $this->basePricePerKg,
            'formatted_price' => 'Rp ' . number_format($this->basePricePerKg, 2, ',', '.') . ' / kg',
            'is_active' => $this->isActive,
            'description' => $this->description,
        ];
    }
}
