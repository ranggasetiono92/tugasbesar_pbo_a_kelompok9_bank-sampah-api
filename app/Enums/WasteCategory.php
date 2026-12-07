<?php

namespace App\Enums;

use App\Exceptions\InvalidWasteWeightException;

/**
 * Enum WasteCategory
 * 
 * Memenuhi Syarat 4: Minimal 1 Enum yang memiliki fungsi/perilaku (behavior / method) di dalamnya.
 * Bukan sekadar nilai statis, melainkan memiliki business logic terkait kategori sampah.
 */
enum WasteCategory: string
{
    case PLASTIC = 'plastic';
    case PAPER = 'paper';
    case METAL = 'metal';
    case GLASS = 'glass';
    case ORGANIC = 'organic';
    case OTHER = 'other';

    /**
     * Mendapatkan faktor pengali harga berdasarkan nilai daur ulang material.
     */
    public function getMultiplier(): float
    {
        return match ($this) {
            self::METAL => 1.5,     // Logam bernilai jual tinggi (tembaga, aluminium)
            self::PLASTIC => 1.25,  // Plastik (PET, HDPE) bernilai sedang-tinggi
            self::GLASS => 1.1,    // Kaca botol
            self::PAPER => 1.0,    // Kertas, kardus
            self::ORGANIC => 0.75, // Sampah organik/kompos
            self::OTHER => 1.0,
        };
    }

    /**
     * Mendapatkan label bahasa Indonesia yang ramah pengguna.
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::PLASTIC => 'Plastik (PET, HDPE, PP)',
            self::PAPER => 'Kertas & Kardus',
            self::METAL => 'Logam & Besi / Aluminium',
            self::GLASS => 'Kaca & Botol Beling',
            self::ORGANIC => 'Sampah Organik / Kompos',
            self::OTHER => 'Lainnya',
        };
    }

    /**
     * Memeriksa apakah sampah termasuk kategori anorganik yang dapat didaur ulang secara mekanis.
     */
    public function isRecyclable(): bool
    {
        return match ($this) {
            self::ORGANIC => false,
            default => true,
        };
    }

    /**
     * Mendapatkan batas minimum berat timbangan dalam kilogram (kg) untuk diterima bank sampah.
     */
    public function getMinimumWeight(): float
    {
        return match ($this) {
            self::METAL => 0.2,   // Logam min. 200 gram
            self::PLASTIC => 0.5, // Plastik min. 500 gram
            self::PAPER => 1.0,   // Kertas min. 1 kg
            self::GLASS => 1.0,   // Kaca min. 1 kg
            self::ORGANIC => 2.0, // Organik min. 2 kg
            self::OTHER => 0.001,
        };
    }

    /**
     * Menghitung poin lingkungan (Eco-Points) berdasarkan berat sampah yang disetor.
     */
    public function calculateEcoPoints(float $weightInKg): int
    {
        $pointsPerKg = match ($this) {
            self::METAL => 30,
            self::PLASTIC => 20,
            self::GLASS => 15,
            self::PAPER => 10,
            self::ORGANIC => 5,
            self::OTHER => 0,
        };

        return (int) round($weightInKg * $pointsPerKg);
    }

    /**
     * Memvalidasi apakah berat memenuhi batas minimum untuk kategori ini.
     * Jika tidak valid, dapat melempar InvalidWasteWeightException.
     * 
     * @throws InvalidWasteWeightException
     */
    public function validateWeight(float $weightInKg): bool
    {
        $min = $this->getMinimumWeight();
        if ($weightInKg < $min) {
            throw new InvalidWasteWeightException($this, $weightInKg, $min);
        }
        return true;
    }
}
