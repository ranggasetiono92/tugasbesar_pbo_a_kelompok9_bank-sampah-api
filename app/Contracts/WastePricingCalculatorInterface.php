<?php

namespace App\Contracts;

use App\Enums\WasteCategory;

/**
 * Interface WastePricingCalculatorInterface
 * 
 * Memenuhi Syarat 3: Interface kontrak yang wajib diimplementasikan
 * oleh minimal 2 class berbeda dengan algoritma perhitungan harga yang berbeda.
 */
interface WastePricingCalculatorInterface
{
    /**
     * Menghitung total nilai nominal rupiah dari penyetoran sampah.
     * 
     * @param WasteCategory $category Kategori material sampah
     * @param float $weightInKg Berat timbangan dalam kilogram
     * @param float $basePricePerKg Harga dasar per kilogram dari master data
     * @return float Total harga yang dihitung
     */
    public function calculatePrice(WasteCategory $category, float $weightInKg, float $basePricePerKg): float;

    /**
     * Mendapatkan nama skema kalkulator harga untuk transparansi perhitungan.
     */
    public function getCalculatorName(): string;

    /**
     * Mendapatkan rincian deskripsi bonus atau penyesuaian yang diterapkan.
     */
    public function getCalculationDescription(WasteCategory $category, float $weightInKg, float $basePricePerKg): string;
}
