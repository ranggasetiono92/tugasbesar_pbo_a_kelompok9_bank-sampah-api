<?php

namespace App\Http\Controllers;

use App\Contracts\WasteItemRepositoryInterface;
use App\Enums\WasteCategory;
use App\Models\WasteItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class WasteItemController extends Controller
{
    public function __construct(private readonly WasteItemRepositoryInterface $wasteItemRepo)
    {
    }

    public function index(): JsonResponse
    {
        $items = array_map(
            static fn ($item) => $item->toArray(),
            $this->wasteItemRepo->getActiveItems()
        );

        return $this->jsonResponse($items, 'Katalog sampah aktif berhasil diambil.');
    }

    public function show(int $id): JsonResponse
    {
        $item = $this->wasteItemRepo->findById($id);
        if ($item === null) {
            return $this->jsonError("Katalog sampah dengan ID {$id} tidak ditemukan.", 404);
        }

        return $this->jsonResponse($item->toArray(), 'Detail sampah berhasil diambil.');
    }

    public function byCategory(string $categoryStr): JsonResponse
    {
        try {
            $category = WasteCategory::from(strtolower($categoryStr));
        } catch (Throwable) {
            return $this->jsonError(
                "Kategori sampah '{$categoryStr}' tidak valid. Pilihan: plastic, paper, metal, glass, organic, other.",
                400
            );
        }

        $items = array_map(
            static fn ($item) => $item->toArray(),
            $this->wasteItemRepo->getByCategory($category)
        );

        return $this->jsonResponse(
            $items,
            "Daftar sampah untuk kategori '{$category->getLabel()}' berhasil diambil."
        );
    }

    public function store(Request $request): JsonResponse
    {
        $input = $request->all();
        $name = $input['name'] ?? $input['nama'] ?? null;
        $price = $input['base_price_per_kg'] ?? $input['harga_per_kg'] ?? null;
        $categoryCode = $input['category'] ?? 'other';
        $unit = $input['unit'] ?? $input['satuan'] ?? 'kg';

        if (!is_string($name) || trim($name) === '' || !is_numeric($price) || (float) $price <= 0) {
            return $this->jsonError("Field 'nama' dan 'harga_per_kg' wajib diisi dengan benar.", 422);
        }
        if (!is_string($categoryCode)) {
            return $this->jsonError("Field 'category' tidak valid.", 422);
        }
        if (!is_string($unit) || trim($unit) === '') {
            return $this->jsonError("Field 'satuan' tidak boleh kosong.", 422);
        }

        try {
            $category = WasteCategory::from(strtolower($categoryCode));

            $item = new WasteItem(
                null,
                $name,
                $category,
                (float) $price,
                isset($input['is_active']) ? (bool) $input['is_active'] : true,
                $input['description'] ?? '',
                $unit
            );

            $savedItem = $this->wasteItemRepo->save($item);

            return $this->jsonResponse($savedItem->toArray(), 'Jenis sampah baru berhasil ditambahkan ke katalog.', 201);
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $item = $this->wasteItemRepo->findById($id);
        if ($item === null) {
            return $this->jsonError("Katalog sampah dengan ID {$id} tidak ditemukan.", 404);
        }

        $input = $request->all();
        if (empty($input)) {
            return $this->jsonError('Data pembaruan tidak boleh kosong.', 422);
        }

        try {
            $updatedItem = new WasteItem(
                $id,
                $input['name'] ?? $input['nama'] ?? $item->getName(),
                isset($input['category'])
                    ? WasteCategory::from(strtolower($input['category']))
                    : $item->getCategory(),
                isset($input['base_price_per_kg']) || isset($input['harga_per_kg'])
                    ? (float) ($input['base_price_per_kg'] ?? $input['harga_per_kg'])
                    : $item->getBasePricePerKg(),
                isset($input['is_active']) ? (bool) $input['is_active'] : $item->isActive(),
                $input['description'] ?? $item->getDescription(),
                $input['unit'] ?? $input['satuan'] ?? $item->getUnit()
            );
            $savedItem = $this->wasteItemRepo->save($updatedItem);

            return $this->jsonResponse($savedItem->toArray(), 'Informasi katalog sampah berhasil diperbarui.');
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        if ($this->wasteItemRepo->findById($id) === null) {
            return $this->jsonError("Katalog sampah dengan ID {$id} tidak ditemukan.", 404);
        }

        try {
            $this->wasteItemRepo->delete($id);

            return $this->jsonResponse(
                ['deleted_id' => $id],
                "Jenis sampah dengan ID {$id} berhasil dihapus dari katalog."
            );
        } catch (Throwable $exception) {
            return $this->jsonError($exception->getMessage(), 400);
        }
    }
}
