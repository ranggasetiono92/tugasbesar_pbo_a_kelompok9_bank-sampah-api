<?php

namespace App\Models;

/**
 * Class WasteDepositDetail
 * 
 * Baris item rincian penyetoran sampah (relasi komposisi dari DepositTransaction).
 */
class WasteDepositDetail
{
    private ?int $id;
    private ?int $depositTransactionId;
    private WasteItem $wasteItem;
    private float $weightInKg;
    private float $pricePerKg;
    private float $subtotal;
    private int $ecoPoints;

    public function __construct(
        ?int $id,
        ?int $depositTransactionId,
        WasteItem $wasteItem,
        float $weightInKg,
        float $pricePerKg,
        float $subtotal,
        int $ecoPoints = 0
    ) {
        $this->id = $id;
        $this->depositTransactionId = $depositTransactionId;
        $this->wasteItem = $wasteItem;
        $this->weightInKg = $weightInKg;
        $this->pricePerKg = $pricePerKg;
        $this->subtotal = $subtotal;
        $this->ecoPoints = $ecoPoints;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getDepositTransactionId(): ?int
    {
        return $this->depositTransactionId;
    }

    public function setDepositTransactionId(int $id): void
    {
        $this->depositTransactionId = $id;
    }

    public function getWasteItem(): WasteItem
    {
        return $this->wasteItem;
    }

    public function getWeightInKg(): float
    {
        return $this->weightInKg;
    }

    public function getPricePerKg(): float
    {
        return $this->pricePerKg;
    }

    public function getSubtotal(): float
    {
        return $this->subtotal;
    }

    public function getEcoPoints(): int
    {
        return $this->ecoPoints;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'setoran_id' => $this->depositTransactionId,
            'jenis_sampah_id' => $this->wasteItem->getId(),
            'waste_item' => $this->wasteItem->toArray(),
            'weight_in_kg' => $this->weightInKg,
            'berat' => $this->weightInKg,
            'price_per_kg' => $this->pricePerKg,
            'subtotal' => $this->subtotal,
            'formatted_subtotal' => 'Rp ' . number_format($this->subtotal, 2, ',', '.'),
            'eco_points' => $this->ecoPoints,
        ];
    }
}
