<?php

namespace App\Exceptions;

use App\Enums\WasteCategory;
use Exception;

/**
 * Custom Exception: InvalidWasteWeightException
 * 
 * Memenuhi Syarat 5: Mampu menyimpan dan membawa data spesifik error.
 * Dilempar ketika berat timbangan sampah berada di bawah batas minimum yang ditentukan.
 */
class InvalidWasteWeightException extends Exception
{
    private WasteCategory $category;
    private float $actualWeight;
    private float $minimumRequiredWeight;

    public function __construct(
        WasteCategory $category,
        float $actualWeight,
        float $minimumRequiredWeight,
        string $message = "Berat sampah tidak memenuhi batas minimum penimbangan."
    ) {
        $this->category = $category;
        $this->actualWeight = $actualWeight;
        $this->minimumRequiredWeight = $minimumRequiredWeight;

        $detailedMessage = sprintf(
            "%s (Kategori: %s, Berat Timbangan: %.2f kg, Batas Minimum: %.2f kg)",
            $message,
            $category->getLabel(),
            $actualWeight,
            $minimumRequiredWeight
        );

        parent::__construct($detailedMessage, 422);
    }

    public function getCategory(): WasteCategory
    {
        return $this->category;
    }

    public function getActualWeight(): float
    {
        return $this->actualWeight;
    }

    public function getMinimumRequiredWeight(): float
    {
        return $this->minimumRequiredWeight;
    }

    /**
     * Mengembalikan data spesifik error dalam format array untuk respons JSON API.
     */
    public function getContextData(): array
    {
        return [
            'error_type' => 'INVALID_WASTE_WEIGHT',
            'category_code' => $this->category->value,
            'category_name' => $this->category->getLabel(),
            'actual_weight_kg' => $this->actualWeight,
            'minimum_weight_kg' => $this->minimumRequiredWeight,
            'suggestion' => sprintf(
                "Kumpulkan sampah kategori %s hingga mencapai minimal %.2f kg sebelum disetorkan.",
                $this->category->getLabel(),
                $this->minimumRequiredWeight
            ),
        ];
    }
}
