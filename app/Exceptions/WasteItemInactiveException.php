<?php

namespace App\Exceptions;

use Exception;

/**
 * Custom Exception: WasteItemInactiveException
 * 
 * Memenuhi Syarat 5: Mampu menyimpan dan membawa data spesifik error.
 * Dilempar saat nasabah mencoba menyetor jenis sampah yang sedang tidak aktif atau tidak diterima oleh bank sampah.
 */
class WasteItemInactiveException extends Exception
{
    private int $wasteItemId;
    private string $itemName;
    private string $reason;

    public function __construct(
        int $wasteItemId,
        string $itemName,
        string $reason = "Gudang penampungan sedang penuh atau jenis sampah ini dinonaktifkan.",
        string $message = "Jenis sampah saat ini sedang tidak dapat disetorkan."
    ) {
        $this->wasteItemId = $wasteItemId;
        $this->itemName = $itemName;
        $this->reason = $reason;

        $detailedMessage = sprintf(
            "%s (ID Sampah: %d, Nama: '%s', Alasan: %s)",
            $message,
            $wasteItemId,
            $itemName,
            $reason
        );

        parent::__construct($detailedMessage, 400);
    }

    public function getWasteItemId(): int
    {
        return $this->wasteItemId;
    }

    public function getItemName(): string
    {
        return $this->itemName;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    /**
     * Mengembalikan data spesifik error dalam format array untuk respons JSON API.
     */
    public function getContextData(): array
    {
        return [
            'error_type' => 'WASTE_ITEM_INACTIVE',
            'waste_item_id' => $this->wasteItemId,
            'item_name' => $this->itemName,
            'reason' => $this->reason,
            'suggestion' => 'Silakan pilih jenis sampah lain yang masih aktif dalam katalog.',
        ];
    }
}
