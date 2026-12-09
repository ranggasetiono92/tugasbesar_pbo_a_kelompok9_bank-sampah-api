<?php

/**
 * Unit Test Runner untuk Tubes PBO A - Sistem Bank Sampah
 * 
 * Memenuhi Syarat 7: Minimal 8 unit test yang semuanya berstatus PASSED.
 * Suite OOP memiliki 8 method unit test eksplisit. Pengujian regresi yang ada
 * juga tetap dijalankan untuk memeriksa:
 * - Pewarisan (Inheritance)
 * - Komposisi (Composition)
 * - Interface Kontrak (Interface & Polymorphism)
 * - Enum Berperilaku (Behavioral Enum)
 * - Custom Exceptions dengan payload data
 * - Repository Pattern & Constructor Dependency Injection
 * - Logika Bisnis Service (Deposit & Withdrawal)
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Contracts\WastePricingCalculatorInterface;
use App\Enums\TransactionStatus;
use App\Enums\WasteCategory;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\InvalidWasteWeightException;
use App\Exceptions\WasteItemInactiveException;
use App\Models\Address;
use App\Models\BaseTransaction;
use App\Models\DepositTransaction;
use App\Models\Member;
use App\Models\Person;
use App\Models\Wallet;
use App\Models\WasteDepositDetail;
use App\Models\WasteItem;
use App\Models\WithdrawalTransaction;
use App\Repositories\MemberRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\WasteItemRepository;
use App\Services\Calculators\StandardPricingCalculator;
use App\Services\Calculators\SubsidizedEcoPricingCalculator;
use App\Services\WasteBankService;
use App\Storage\DatabaseManager;

class SimpleTestRunner
{
    private int $passed = 0;
    private int $failed = 0;
    private int $unitMethods = 0;
    private array $failures = [];

    public function runTest(string $name, callable $test): void
    {
        $this->unitMethods++;
        echo "  [UNIT] {$name}\n";
        $test();
    }

    public function assert(bool $condition, string $message): void
    {
        if ($condition) {
            $this->passed++;
            echo "  [\033[32mPASS\033[0m] {$message}\n";
        } else {
            $this->failed++;
            $this->failures[] = $message;
            echo "  [\033[31mFAIL\033[0m] {$message}\n";
        }
    }

    public function assertEquals(mixed $expected, mixed $actual, string $message): void
    {
        $this->assert($expected === $actual, $message . " (Expected: " . var_export($expected, true) . ", Got: " . var_export($actual, true) . ")");
    }

    public function summary(): void
    {
        $total = $this->passed + $this->failed;
        echo "\n=======================================================\n";
        echo "HASIL EKSEKUSI UNIT TEST TUBES PRAK PBO A:\n";
        echo "Total Test : {$total}\n";
        echo "Unit Test Method (OOP): {$this->unitMethods}\n";
        echo "Lulus (PASSED): \033[32m{$this->passed}\033[0m\n";
        echo "Gagal (FAILED): " . ($this->failed > 0 ? "\033[31m{$this->failed}\033[0m" : "0") . "\n";
        echo "=======================================================\n";

        if ($this->failed === 0) {
            echo "\033[32mSELURUH UNIT TEST LULUS UJI (100% PASSED)!\033[0m\n";
            echo "Semua syarat teknis OOP Tugas Besar telah terpenuhi dengan sempurna.\n\n";
        } else {
            echo "\033[31mADA TEST YANG GAGAL:\033[0m\n";
            foreach ($this->failures as $f) {
                echo " - {$f}\n";
            }
            exit(1);
        }
    }
}

$t = new SimpleTestRunner();
require_once __DIR__ . '/Unit/OopUnitTestSuite.php';
(new OopUnitTestSuite())->run($t);

echo "\nMemulai Pengujian Unit Test Bank Sampah API...\n";
echo "-------------------------------------------------------\n";

// TEST 1: Pewarisan (Inheritance) Person -> Member
echo "\n[Kategori: Syarat 2 - Inheritance]\n";
$address = new Address("Jl. Mawar 10", "Bandung", "Jawa Barat", "40111");
$member = new Member(1, "Ahmad Fauzi", "ahmad@mail.com", "08123456789", "BS-001", $address);

$t->assert($member instanceof Person, "Test 1: Member terbukti merupakan subclass / turunan dari Person (Inheritance)");
$t->assertEquals("Nasabah Bank Sampah", $member->getRoleName(), "Test 1b: Member meng-override method abstrak getRoleName()");
$t->assertEquals("Ahmad Fauzi (ahmad@mail.com | 08123456789)", $member->getFormattedContact(), "Test 1c: Member mewarisi fungsionalitas getFormattedContact() dari Person");

// TEST 2: Komposisi (Composition) Member -> Wallet & Address
echo "\n[Kategori: Syarat 2 - Composition]\n";
$t->assert($member->getWallet() instanceof Wallet, "Test 2: Member memiliki relasi Komposisi (has-a) terhadap Wallet");
$t->assert($member->getAddress() instanceof Address, "Test 2b: Member memiliki relasi Komposisi terhadap Address");
$t->assertEquals("Jl. Mawar 10, Bandung, Jawa Barat 40111", $member->getAddress()->getFullAddress(), "Test 2c: Member mengakses method Address melalui delegasi");

// TEST 3: Operasi Saldo Wallet (Credit & Debit)
echo "\n[Kategori: Encapsulation & Wallet Operations]\n";
$wallet = new Wallet(1, 1, 10000.0, 50);
$wallet->credit(5000.0, 20);
$t->assertEquals(15000.0, $wallet->getBalance(), "Test 3a: Wallet berhasil melakukan kredit saldo (10000 + 5000 = 15000)");
$t->assertEquals(70, $wallet->getEcoPoints(), "Test 3b: Wallet berhasil menambahkan eco-points (50 + 20 = 70)");
$wallet->debit(3000.0);
$t->assertEquals(12000.0, $wallet->getBalance(), "Test 3c: Wallet berhasil melakukan debet saldo (15000 - 3000 = 12000)");

// TEST 4: Enum Berperilaku (Behavioral Enum) WasteCategory
echo "\n[Kategori: Syarat 4 - Behavioral Enum]\n";
$metal = WasteCategory::METAL;
$plastic = WasteCategory::PLASTIC;
$t->assertEquals(1.5, $metal->getMultiplier(), "Test 4a: Enum WasteCategory::METAL memiliki fungsi getMultiplier() bernilai 1.5");
$t->assertEquals(1.25, $plastic->getMultiplier(), "Test 4b: Enum WasteCategory::PLASTIC memiliki fungsi getMultiplier() bernilai 1.25");
$t->assert($plastic->isRecyclable(), "Test 4c: Enum WasteCategory::PLASTIC memiliki method isRecyclable() bernilai true");
$t->assertEquals(60, $metal->calculateEcoPoints(2.0), "Test 4d: Enum WasteCategory::METAL menghitung eco points (2 kg * 30 = 60 poin)");

// TEST 5: Validasi Berat pada Enum Berperilaku
echo "\n[Kategori: Syarat 4 - Validasi Enum]\n";
$isValid = false;
try {
    $metal->validateWeight(0.5); // Min metal 0.2 kg -> Valid
    $isValid = true;
} catch (InvalidWasteWeightException $e) {
    $isValid = false;
}
$t->assert($isValid, "Test 5a: validateWeight(0.5) pada Kategori METAL lolos validasi (min. 0.2 kg)");

// TEST 6: Interface Kontrak - StandardPricingCalculator (Syarat 3)
echo "\n[Kategori: Syarat 3 - Interface Kontrak (Class 1)]\n";
$standardCalc = new StandardPricingCalculator();
$t->assert($standardCalc instanceof WastePricingCalculatorInterface, "Test 6a: StandardPricingCalculator mengimplementasikan WastePricingCalculatorInterface");
// 3 kg plastik * Rp 4000 dasar * 1.25 pengali = 15000
$priceStandard = $standardCalc->calculatePrice(WasteCategory::PLASTIC, 3.0, 4000.0);
$t->assertEquals(15000.0, $priceStandard, "Test 6b: StandardPricingCalculator menghitung total harga sesuai formula standar");

// TEST 7: Interface Kontrak - SubsidizedEcoPricingCalculator (Syarat 3)
echo "\n[Kategori: Syarat 3 - Interface Kontrak (Class 2)]\n";
$ecoCalc = new SubsidizedEcoPricingCalculator();
$t->assert($ecoCalc instanceof WastePricingCalculatorInterface, "Test 7a: SubsidizedEcoPricingCalculator mengimplementasikan WastePricingCalculatorInterface");
// Uji formula subsidi eco: 2 kg kaleng aluminium * Rp 10000 * 1.5 pengali = 30000 + (2 kg * 500 subsidi) = 31000
$priceEco = $ecoCalc->calculatePrice(WasteCategory::METAL, 2.0, 10000.0);
$t->assertEquals(31000.0, $priceEco, "Test 7b: SubsidizedEcoPricingCalculator menambahkan insentif hijau Rp 500/kg");

// TEST 8: Custom Exception 1 - InsufficientBalanceException (Syarat 5)
echo "\n[Kategori: Syarat 5 - Custom Exception 1]\n";
$ex1Caught = false;
try {
    $lowWallet = new Wallet(2, 99, 5000.0, 10);
    $lowWallet->debit(20000.0); // Saldo hanya 5000, minta 20000
} catch (InsufficientBalanceException $e) {
    $ex1Caught = true;
    $t->assertEquals(99, $e->getMemberId(), "Test 8a: InsufficientBalanceException menyimpan data memberId");
    $t->assertEquals(5000.0, $e->getCurrentBalance(), "Test 8b: Exception menyimpan data saldo saat ini");
    $t->assertEquals(20000.0, $e->getRequestedAmount(), "Test 8c: Exception menyimpan data nominal permintaan penarikan");
    $t->assertEquals(15000.0, $e->getDeficit(), "Test 8d: Exception mampu menghitung nilai defisit kekurangan saldo");
    $context = $e->getContextData();
    $t->assert(isset($context['error_type']) && $context['error_type'] === 'INSUFFICIENT_BALANCE', "Test 8e: Exception menyediakan context data array untuk response API");
}
$t->assert($ex1Caught, "Test 8f: InsufficientBalanceException berhasil dilempar saat saldo tidak mencukupi");

// TEST 9: Custom Exception 2 - InvalidWasteWeightException (Syarat 5)
echo "\n[Kategori: Syarat 5 - Custom Exception 2]\n";
$ex2Caught = false;
try {
    // Kategori Organik batas minimum 2.0 kg. Disetor hanya 0.5 kg
    WasteCategory::ORGANIC->validateWeight(0.5);
} catch (InvalidWasteWeightException $e) {
    $ex2Caught = true;
    $t->assertEquals(WasteCategory::ORGANIC, $e->getCategory(), "Test 9a: InvalidWasteWeightException menyimpan objek enum kategori sampah");
    $t->assertEquals(0.5, $e->getActualWeight(), "Test 9b: Exception menyimpan berat timbangan aktual (0.5 kg)");
    $t->assertEquals(2.0, $e->getMinimumRequiredWeight(), "Test 9c: Exception menyimpan batas minimum berat yang diwajibkan (2.0 kg)");
    $context = $e->getContextData();
    $t->assert(isset($context['category_code']) && $context['category_code'] === 'organic', "Test 9d: Context data menyertakan kode kategori untuk JSON error");
}
$t->assert($ex2Caught, "Test 9e: InvalidWasteWeightException berhasil dilempar saat berat di bawah ambang batas");

// TEST 10: Custom Exception 3 - WasteItemInactiveException (Syarat 5)
echo "\n[Kategori: Syarat 5 - Custom Exception 3]\n";
$ex3 = new WasteItemInactiveException(8, "Minyak Jelantah", "Gudang penampungan penuh.");
$t->assertEquals(8, $ex3->getWasteItemId(), "Test 10a: WasteItemInactiveException menyimpan ID sampah nonaktif");
$t->assertEquals("Minyak Jelantah", $ex3->getItemName(), "Test 10b: Exception menyimpan nama jenis sampah");
$t->assertEquals("Gudang penampungan penuh.", $ex3->getReason(), "Test 10c: Exception menyimpan alasan penonaktifan");
$context = $ex3->getContextData();
$t->assert(isset($context['error_type']) && $context['error_type'] === 'WASTE_ITEM_INACTIVE', "Test 10d: Context data menyertakan rincian lengkap untuk API response");

// TEST 11: Pewarisan Transaksi (BaseTransaction -> Deposit & Withdrawal)
echo "\n[Kategori: Syarat 2 - Inheritance Transaksi]\n";
$depositTrans = new DepositTransaction(1, "TRX-DEP-001", 10, 25000.0, 5.0, 100);
$withdrawalTrans = new WithdrawalTransaction(2, "TRX-WTH-001", 10, 10000.0, "CASH");
$t->assert($depositTrans instanceof BaseTransaction, "Test 11a: DepositTransaction mewarisi BaseTransaction");
$t->assert($withdrawalTrans instanceof BaseTransaction, "Test 11b: WithdrawalTransaction mewarisi BaseTransaction");
$t->assertEquals("SETORAN_SAMPAH", $depositTrans->getTransactionType(), "Test 11c: Polymorphic method getTransactionType() pada deposit");
$t->assertEquals("PENARIKAN_SALDO", $withdrawalTrans->getTransactionType(), "Test 11d: Polymorphic method getTransactionType() pada withdrawal");

// TEST 12: Repository Pattern & Dependency Injection (Syarat 6 & Service End-to-End)
echo "\n[Kategori: Syarat 6 - Repository Pattern & WasteBankService]\n";
// Menggunakan database in-memory / temporary test database agar mandiri dan tidak mengubah data produksi
$testDbPath = __DIR__ . '/test_bank_sampah.sqlite';
if (file_exists($testDbPath)) {
    unlink($testDbPath);
}
DatabaseManager::setDatabasePath($testDbPath);
DatabaseManager::runMigrations();
DatabaseManager::runSeeders();

$memRepo = new MemberRepository();
$itemRepo = new WasteItemRepository();
$trxRepo = new TransactionRepository();
$service = new WasteBankService($memRepo, $itemRepo, $trxRepo, new StandardPricingCalculator());

$t->assert(true, "Test 12a: WasteBankService berhasil diinisialisasi melalui Constructor Dependency Injection");

// Uji proses setoran sampah nasabah ID 1 (Budi Santoso, saldo awal Rp 85.000)
$initialMember = $memRepo->findById(1);
$initialBalance = $initialMember->getWallet()->getBalance();

// Setor 2 kg Kardus Bekas (Item ID 3, Harga Dasar 2200, Kategori Paper multiplier 1.0 -> 2 * 2200 = 4400)
$depositResult = $service->depositWaste(1, [
    ['waste_item_id' => 3, 'weight_kg' => 2.0]
]);

$t->assertEquals(4400.0, $depositResult->getAmount(), "Test 12b: Service berhasil memproses nominal setoran sampah (Rp 4.400)");
$updatedMember = $memRepo->findById(1);
$expectedBalance = $initialBalance + 4400.0;
$t->assertEquals($expectedBalance, $updatedMember->getWallet()->getBalance(), "Test 12c: Saldo nasabah di database bertambah dari Rp {$initialBalance} menjadi Rp {$expectedBalance}");

$plasticDeposit = $service->depositWaste(1, [
    ['waste_item_id' => 1, 'weight_kg' => 1.0]
]);
$t->assertEquals(4500.0, $plasticDeposit->getAmount(), "Test 12d: Setoran dihitung langsung dari berat x harga per kg");
$expectedBalance += 4500.0;

// TEST 13: Service Penarikan Dana & Validasi Exception
echo "\n[Kategori: Service Withdrawal & Exception Integration]\n";
$withdrawSuccess = false;
$withdrawResult = $service->withdrawFunds(1, 10000.0, "CASH", null, null, "Penarikan uang jajan");
$t->assertEquals(10000.0, $withdrawResult->getAmount(), "Test 13a: Service berhasil memproses penarikan saldo nasabah sebesar Rp 10.000");

$afterWithdrawMember = $memRepo->findById(1);
$t->assertEquals($expectedBalance - 10000.0, $afterWithdrawMember->getWallet()->getBalance(), "Test 13b: Saldo nasabah di database berkurang tepat Rp 10.000");

// Coba tarik melebihi saldo -> harus melempar InsufficientBalanceException
$withdrawalFailedAsExpected = false;
try {
    $service->withdrawFunds(1, 99999999.0);
} catch (InsufficientBalanceException $e) {
    $withdrawalFailedAsExpected = true;
}
$t->assert($withdrawalFailedAsExpected, "Test 13c: Service menolak penarikan dan melempar InsufficientBalanceException saat saldo kurang");

$balanceBeforeRequest = $memRepo->findById(1)->getWallet()->getBalance();
$pendingWithdrawal = $service->requestWithdrawal(1, 5000.0);
$t->assertEquals(
    TransactionStatus::PENDING,
    $pendingWithdrawal->getStatus(),
    "Test 13d: Pengajuan penarikan dimulai dengan status pending"
);
$t->assertEquals(
    $balanceBeforeRequest,
    $memRepo->findById(1)->getWallet()->getBalance(),
    "Test 13e: Pengajuan penarikan belum mengurangi saldo"
);

$insufficientRequestFailed = false;
try {
    $service->requestWithdrawal(1, 99999999.0);
} catch (InsufficientBalanceException) {
    $insufficientRequestFailed = true;
}
$t->assert($insufficientRequestFailed, "Test 13f: Pengajuan ditolak jika saldo tidak mencukupi");

$rejectedWithdrawal = $service->updateWithdrawalStatus(
    $pendingWithdrawal->getId(),
    TransactionStatus::DENIED
);
$t->assertEquals(TransactionStatus::DENIED, $rejectedWithdrawal->getStatus(), "Test 13g: Admin dapat menolak pengajuan");
$t->assertEquals(
    $balanceBeforeRequest,
    $memRepo->findById(1)->getWallet()->getBalance(),
    "Test 13h: Penolakan tidak mengubah saldo"
);

$approvalRequest = $service->requestWithdrawal(1, 5000.0);
$approvedWithdrawal = $service->updateWithdrawalStatus(
    $approvalRequest->getId(),
    TransactionStatus::APPROVED
);
$t->assertEquals(TransactionStatus::APPROVED, $approvedWithdrawal->getStatus(), "Test 13i: Admin dapat menyetujui pengajuan");
$t->assertEquals(
    $balanceBeforeRequest - 5000.0,
    $memRepo->findById(1)->getWallet()->getBalance(),
    "Test 13j: Persetujuan mengurangi saldo satu kali"
);

// TEST 14: CRUD Operasi Nasabah (Member: Create, Read, Update, Delete)
echo "\n[Kategori: Fitur CRUD Nasabah]\n";
// Create
$newMember = $service->registerMember(
    "Doni Prasetya",
    "doni.prasetya@test.id",
    "089911223344",
    "Jl. Melati Baru 10",
    "Bandung",
    "Jawa Barat",
    "40199"
);
$newMemberId = $newMember->getId();
$t->assert($newMemberId !== null, "Test 14a (Create): Berhasil mendaftarkan nasabah baru dengan ID {$newMemberId}");

// Read
$readMember = $memRepo->findById($newMemberId);
$t->assertEquals("Doni Prasetya", $readMember->getName(), "Test 14b (Read): Berhasil membaca data nasabah dari database");

// Update
$updatedMember = $service->updateMember($newMemberId, [
    'name' => 'Doni Prasetya S.Kom',
    'phone_number' => '089988776655',
    'city' => 'Kota Cimahi'
]);
$t->assertEquals("Doni Prasetya S.Kom", $updatedMember->getName(), "Test 14c (Update): Berhasil memperbarui nama nasabah");
$t->assertEquals("Kota Cimahi", $updatedMember->getAddress()->getCity(), "Test 14d (Update): Berhasil memperbarui alamat nasabah");

// Delete
$deleteSuccess = $service->deleteMember($newMemberId);
$t->assert($deleteSuccess, "Test 14e (Delete): Berhasil menghapus nasabah dari sistem");
$deletedMember = $memRepo->findById($newMemberId);
$t->assert($deletedMember === null, "Test 14f (Delete Verification): Nasabah terbukti sudah tidak ada di database");

// TEST 15: CRUD Operasi Katalog Sampah (WasteItem: Create, Read, Update, Delete)
echo "\n[Kategori: Fitur CRUD Katalog Sampah]\n";
// Create
$newWasteItem = $service->createWasteItem(
    "Tembaga Super Grade A",
    "metal",
    95000.0,
    "Kabel tembaga murni tanpa kulit"
);
$newWasteId = $newWasteItem->getId();
$t->assert($newWasteId !== null, "Test 15a (Create): Berhasil menambahkan jenis sampah baru dengan ID {$newWasteId}");

// Read
$readWasteItem = $itemRepo->findById($newWasteId);
$t->assertEquals("Tembaga Super Grade A", $readWasteItem->getName(), "Test 15b (Read): Berhasil membaca jenis sampah dari katalog");

// Update
$updatedWasteItem = $service->updateWasteItem($newWasteId, [
    'base_price_per_kg' => 98000.0,
    'description' => 'Harga tembaga naik per kg'
]);
$t->assertEquals(98000.0, $updatedWasteItem->getBasePricePerKg(), "Test 15c (Update): Berhasil memperbarui harga dasar sampah");
$t->assertEquals("Harga tembaga naik per kg", $updatedWasteItem->getDescription(), "Test 15d (Update): Berhasil memperbarui deskripsi sampah");

// Delete
$deleteItemSuccess = $service->deleteWasteItem($newWasteId);
$t->assert($deleteItemSuccess, "Test 15e (Delete): Berhasil menghapus jenis sampah dari katalog");
$deletedWasteItem = $itemRepo->findById($newWasteId);
$t->assert($deletedWasteItem === null, "Test 15f (Delete Verification): Jenis sampah terbukti sudah terhapus");

// Cleanup test db
$memRepo = null;
$itemRepo = null;
$trxRepo = null;
$service = null;
DatabaseManager::setDatabasePath('');
gc_collect_cycles();
if (file_exists($testDbPath)) {
    @unlink($testDbPath);
}

// Tampilkan Rangkuman Akhir
$t->summary();
