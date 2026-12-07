<?php

namespace App\Services\Calculators;

use App\Contracts\WastePricingCalculatorInterface;
use App\Enums\WasteCategory;

/**
 * Class SubsidizedEcoPricingCalculator
 * 
 * Implementasi 2 dari WastePricingCalculatorInterface.
 * Menerapkan skema harga bersubsidi ramah lingkungan (Green Eco-Subsidy).
 * Memberikan insentif subsidi pemerintah/CSR tambahan sebesar Rp 500/kg untuk material
 * anorganik bernilai tinggi (Metal & Plastik) serta bonus volume 10% jika berat total >= 5 kg.
 */
class SubsidizedEcoPricingCalculator implements WastePricingCalculatorInterface
{
    private const GREEN_INCENTIVE_PER_KG = 500.0;
    private const BULK_THRESHOLD_KG = 5.0;
    private const BULK_BONUS_PERCENT = 0.10; // 10% bonus jika setor >= 5 kg

    public function calculatePrice(WasteCategory $category, float $weightInKg, float $basePricePerKg): float
    {
        // 1. Nilai dasar standar
        $multiplier = $category->getMultiplier();
        $baseTotal = $weightInKg * $basePricePerKg * $multiplier;

        // 2. Insentif hijau untuk material daur ulang anorganik (Metal & Plastik)
        $greenIncentive = 0.0;
        if ($category === WasteCategory::METAL || $category === WasteCategory::PLASTIC) {
            $greenIncentive = $weightInKg * self::GREEN_INCENTIVE_PER_KG;
        }

        $subtotal = $baseTotal + $greenIncentive;

        // 3. Bonus volume jika setor banyak (>= 5 kg)
        if ($weightInKg >= self::BULK_THRESHOLD_KG) {
            $subtotal += ($subtotal * self::BULK_BONUS_PERCENT);
        }

        return round($subtotal, 2);
    }

    public function getCalculatorName(): string
    {
        return 'Kalkulator Subsidi Eco-Green (CSR & Ramah Lingkungan)';
    }

    public function getCalculationDescription(WasteCategory $category, float $weightInKg, float $basePricePerKg): string
    {
        $total = $this->calculatePrice($category, $weightInKg, $basePricePerKg);
        $incentive = ($category === WasteCategory::METAL || $category === WasteCategory::PLASTIC) 
            ? sprintf(" + Insentif Hijau (Rp %.2f/kg)", self::GREEN_INCENTIVE_PER_KG) 
            : "";
        $bonus = ($weightInKg >= self::BULK_THRESHOLD_KG) 
            ? " + Bonus Volume 10%" 
            : "";

        return sprintf(
            "Skema Subsidi Eco: Bobot %.2f kg, Kategori %s%s%s -> Total Akhir: Rp %.2f",
            $weightInKg,
            $category->getLabel(),
            $incentive,
            $bonus,
            $total
        );
    }
}
