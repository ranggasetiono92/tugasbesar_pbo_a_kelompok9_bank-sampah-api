<?php

namespace App\Services\Calculators;

use App\Contracts\WastePricingCalculatorInterface;
use App\Enums\WasteCategory;

/**
 * Class StandardPricingCalculator
 * 
 * Implementasi 1 dari WastePricingCalculatorInterface.
 * Menerapkan skema perhitungan standar komersial bank sampah berdasarkan
 * bobot dikali harga dasar dan pengali kategori material.
 */
class StandardPricingCalculator implements WastePricingCalculatorInterface
{
    public function calculatePrice(WasteCategory $category, float $weightInKg, float $basePricePerKg): float
    {
        $multiplier = $category->getMultiplier();
        $total = $weightInKg * $basePricePerKg * $multiplier;
        return round($total, 2);
    }

    public function getCalculatorName(): string
    {
        return 'Kalkulator Standar Komersial';
    }

    public function getCalculationDescription(WasteCategory $category, float $weightInKg, float $basePricePerKg): string
    {
        $multiplier = $category->getMultiplier();
        $total = $this->calculatePrice($category, $weightInKg, $basePricePerKg);
        return sprintf(
            "Perhitungan Standar: %.2f kg x Rp %.2f x Pengali Kategori %.2f = Rp %.2f",
            $weightInKg,
            $basePricePerKg,
            $multiplier,
            $total
        );
    }
}
