<?php

namespace App\Console;

use App\Contracts\MemberRepositoryInterface;
use App\Contracts\WasteItemRepositoryInterface;
use App\Enums\WasteCategory;
use App\Models\WasteItem;
use App\Services\WasteBankService;
use RuntimeException;
use Throwable;

final class CliInputClosedException extends RuntimeException
{
}

class CrudCommand
{
    public function __construct(
        private MemberRepositoryInterface $memberRepository,
        private WasteItemRepositoryInterface $wasteItemRepository,
        private WasteBankService $wasteBankService
    ) {
    }

    public function run(): void
    {
        try {
            while (true) {
                echo "\n=== MENU CRUD BANK SAMPAH ===\n";
                echo "1. Data nasabah\n";
                echo "2. Katalog sampah\n";
                echo "0. Keluar\n";
                $choice = $this->prompt("Pilih menu: ");

                if ($choice === '0') {
                    echo "Program CRUD selesai.\n";
                    return;
                }

                if ($choice === '1') {
                    $this->runEntityMenu('nasabah');
                } elseif ($choice === '2') {
                    $this->runEntityMenu('katalog sampah');
                } else {
                    echo "[INFO] Pilihan tidak tersedia.\n";
                }
            }
        } catch (CliInputClosedException) {
            echo "\n[INFO] Input terminal ditutup. Program CRUD selesai.\n";
        }
    }

    private function runEntityMenu(string $entity): void
    {
        while (true) {
            echo "\n=== CRUD " . strtoupper($entity) . " ===\n";
            echo "1. Create (tambah)\n";
            echo "2. Read (lihat)\n";
            echo "3. Update (ubah)\n";
            echo "4. Delete (hapus)\n";
            echo "0. Kembali\n";
            $choice = $this->prompt("Pilih operasi: ");

            if ($choice === '0') {
                return;
            }

            try {
                if ($entity === 'nasabah') {
                    $this->runMemberAction($choice);
                } else {
                    $this->runWasteItemAction($choice);
                }
            } catch (CliInputClosedException $e) {
                throw $e;
            } catch (Throwable $e) {
                echo "[ERROR] " . $e->getMessage() . "\n";
            }
        }
    }

    private function runMemberAction(string $action): void
    {
        switch ($action) {
            case '1':
                $member = $this->wasteBankService->registerMember(
                    $this->requiredInput('Nama: '),
                    $this->requiredInput('Email: '),
                    $this->requiredInput('Nomor telepon: '),
                    $this->requiredInput('Alamat jalan: '),
                    $this->requiredInput('Kota: '),
                    $this->requiredInput('Provinsi: '),
                    $this->requiredInput('Kode pos: ')
                );
                $this->printRecord($member);
                echo "[SUKSES] Nasabah berhasil dibuat.\n";
                break;

            case '2':
                $id = $this->prompt('ID nasabah (kosong untuk melihat semua): ');
                if ($id === '') {
                    $this->printRecords($this->memberRepository->getAll());
                    break;
                }
                $member = $this->memberRepository->findById($this->positiveId($id));
                if ($member === null) {
                    echo "[INFO] Nasabah tidak ditemukan.\n";
                    break;
                }
                $this->printRecord($member);
                break;

            case '3':
                $id = $this->askPositiveId('ID nasabah yang akan diubah: ');
                $member = $this->memberRepository->findById($id);
                if ($member === null) {
                    echo "[INFO] Nasabah tidak ditemukan.\n";
                    break;
                }

                $address = $member->getAddress();
                $updates = [];
                foreach ([
                    'name' => ['Nama', $member->getName()],
                    'email' => ['Email', $member->getEmail()],
                    'phone_number' => ['Nomor telepon', $member->getPhoneNumber()],
                    'street' => ['Alamat jalan', $address->getStreet()],
                    'city' => ['Kota', $address->getCity()],
                    'province' => ['Provinsi', $address->getProvince()],
                    'postal_code' => ['Kode pos', $address->getPostalCode()],
                ] as $field => [$label, $current]) {
                    $value = $this->optionalInput("{$label} [{$current}] (Enter = tetap): ");
                    if ($value !== null) {
                        $updates[$field] = $value;
                    }
                }

                if ($updates === []) {
                    echo "[INFO] Tidak ada perubahan.\n";
                    break;
                }

                $this->printRecord($this->wasteBankService->updateMember($id, $updates));
                echo "[SUKSES] Data nasabah berhasil diperbarui.\n";
                break;

            case '4':
                $id = $this->askPositiveId('ID nasabah yang akan dihapus: ');
                $member = $this->memberRepository->findById($id);
                if ($member === null) {
                    echo "[INFO] Nasabah tidak ditemukan.\n";
                    break;
                }
                if (!$this->confirm("Hapus nasabah {$member->getName()}? (y/N): ")) {
                    echo "[INFO] Penghapusan dibatalkan.\n";
                    break;
                }
                $this->wasteBankService->deleteMember($id);
                echo "[SUKSES] Nasabah berhasil dihapus.\n";
                break;

            default:
                echo "[INFO] Pilihan operasi tidak tersedia.\n";
        }
    }

    private function runWasteItemAction(string $action): void
    {
        switch ($action) {
            case '1':
                $item = new WasteItem(
                    null,
                    $this->requiredInput('Nama jenis sampah: '),
                    $this->askCategory(),
                    $this->askPositivePrice('Harga dasar per kg (Rp): '),
                    $this->askYesNo('Status aktif? (Y/n): ', true),
                    $this->optionalInput('Deskripsi (opsional): ') ?? ''
                );
                $this->printRecord($this->wasteItemRepository->save($item));
                echo "[SUKSES] Jenis sampah berhasil dibuat.\n";
                break;

            case '2':
                $id = $this->prompt('ID jenis sampah (kosong untuk melihat semua): ');
                if ($id === '') {
                    $this->printRecords($this->wasteItemRepository->getAll());
                    break;
                }
                $item = $this->wasteItemRepository->findById($this->positiveId($id));
                if ($item === null) {
                    echo "[INFO] Jenis sampah tidak ditemukan.\n";
                    break;
                }
                $this->printRecord($item);
                break;

            case '3':
                $id = $this->askPositiveId('ID jenis sampah yang akan diubah: ');
                $item = $this->wasteItemRepository->findById($id);
                if ($item === null) {
                    echo "[INFO] Jenis sampah tidak ditemukan.\n";
                    break;
                }

                $name = $this->optionalInput("Nama [{$item->getName()}] (Enter = tetap): ");
                $category = $this->optionalCategory($item->getCategory());
                $price = $this->optionalPrice($item->getBasePricePerKg());
                $description = $this->optionalInput(
                    "Deskripsi [{$item->getDescription()}] (Enter = tetap, - = kosongkan): ",
                    true
                );
                $active = $this->optionalYesNo('Status aktif? (y/n, Enter = tetap): ');

                if ($name === null && $category === null && $price === null && $description === null && $active === null) {
                    echo "[INFO] Tidak ada perubahan.\n";
                    break;
                }

                $updatedItem = new WasteItem(
                    $id,
                    $name ?? $item->getName(),
                    $category ?? $item->getCategory(),
                    $price ?? $item->getBasePricePerKg(),
                    $active ?? $item->isActive(),
                    $description ?? $item->getDescription()
                );
                $this->printRecord($this->wasteItemRepository->save($updatedItem));
                echo "[SUKSES] Jenis sampah berhasil diperbarui.\n";
                break;

            case '4':
                $id = $this->askPositiveId('ID jenis sampah yang akan dihapus: ');
                $item = $this->wasteItemRepository->findById($id);
                if ($item === null) {
                    echo "[INFO] Jenis sampah tidak ditemukan.\n";
                    break;
                }
                if (!$this->confirm("Hapus jenis sampah {$item->getName()}? (y/N): ")) {
                    echo "[INFO] Penghapusan dibatalkan.\n";
                    break;
                }
                $this->wasteItemRepository->delete($id);
                echo "[SUKSES] Jenis sampah berhasil dihapus.\n";
                break;

            default:
                echo "[INFO] Pilihan operasi tidak tersedia.\n";
        }
    }

    private function printRecords(array $records): void
    {
        if ($records === []) {
            echo "[INFO] Belum ada data.\n";
            return;
        }

        echo json_encode(
            array_map(static fn($record) => $record->toArray(), $records),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        ) . "\n";
    }

    private function printRecord(object $record): void
    {
        echo json_encode(
            $record->toArray(),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
        ) . "\n";
    }

    private function requiredInput(string $label): string
    {
        while (true) {
            $value = $this->prompt($label);
            if ($value !== '') {
                return $value;
            }
            echo "[INFO] Nilai ini wajib diisi.\n";
        }
    }

    private function optionalInput(string $label, bool $allowClear = false): ?string
    {
        $value = $this->prompt($label);
        if ($value === '') {
            return null;
        }
        if ($allowClear && $value === '-') {
            return '';
        }
        return $value;
    }

    private function askCategory(): WasteCategory
    {
        while (true) {
            $category = strtolower($this->requiredInput('Kategori (plastic/paper/metal/glass/organic): '));
            $wasteCategory = WasteCategory::tryFrom($category);
            if ($wasteCategory !== null) {
                return $wasteCategory;
            }
            echo "[INFO] Kategori tidak valid.\n";
        }
    }

    private function optionalCategory(WasteCategory $current): ?WasteCategory
    {
        while (true) {
            $category = strtolower($this->prompt(
                "Kategori [{$current->value}] (Enter = tetap): "
            ));
            if ($category === '') {
                return null;
            }
            $wasteCategory = WasteCategory::tryFrom($category);
            if ($wasteCategory !== null) {
                return $wasteCategory;
            }
            echo "[INFO] Kategori tidak valid. Pilih plastic, paper, metal, glass, atau organic.\n";
        }
    }

    private function askPositivePrice(string $label): float
    {
        while (true) {
            $value = $this->prompt($label);
            if (is_numeric($value) && (float) $value > 0 && is_finite((float) $value)) {
                return (float) $value;
            }
            echo "[INFO] Harga harus berupa angka lebih besar dari 0.\n";
        }
    }

    private function optionalPrice(float $current): ?float
    {
        while (true) {
            $value = $this->prompt("Harga per kg [{$current}] (Enter = tetap): ");
            if ($value === '') {
                return null;
            }
            if (is_numeric($value) && (float) $value > 0 && is_finite((float) $value)) {
                return (float) $value;
            }
            echo "[INFO] Harga harus berupa angka lebih besar dari 0.\n";
        }
    }

    private function askYesNo(string $label, bool $default): bool
    {
        while (true) {
            $value = strtolower($this->prompt($label));
            if ($value === '') {
                return $default;
            }
            if (in_array($value, ['y', 'yes'], true)) {
                return true;
            }
            if (in_array($value, ['n', 'no'], true)) {
                return false;
            }
            echo "[INFO] Masukkan y atau n.\n";
        }
    }

    private function optionalYesNo(string $label): ?bool
    {
        while (true) {
            $value = strtolower($this->prompt($label));
            if ($value === '') {
                return null;
            }
            if (in_array($value, ['y', 'yes'], true)) {
                return true;
            }
            if (in_array($value, ['n', 'no'], true)) {
                return false;
            }
            echo "[INFO] Masukkan y atau n.\n";
        }
    }

    private function confirm(string $label): bool
    {
        return $this->askYesNo($label, false);
    }

    private function askPositiveId(string $label): int
    {
        while (true) {
            $value = $this->prompt($label);
            if (ctype_digit($value) && (int) $value > 0) {
                return (int) $value;
            }
            echo "[INFO] ID harus berupa angka positif.\n";
        }
    }

    private function positiveId(string $value): int
    {
        if (!ctype_digit($value) || (int) $value <= 0) {
            throw new RuntimeException('ID harus berupa angka positif.');
        }
        return (int) $value;
    }

    private function prompt(string $label): string
    {
        echo $label;
        $input = fgets(STDIN);
        if ($input === false) {
            throw new CliInputClosedException();
        }
        return trim($input);
    }
}
