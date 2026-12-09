<?php

use App\Contracts\WastePricingCalculatorInterface;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Address;
use App\Models\BaseTransaction;
use App\Models\DepositTransaction;
use App\Models\Member;
use App\Models\Person;
use App\Models\Wallet;
use App\Models\WithdrawalTransaction;
use App\Enums\WasteCategory;
use App\Services\Calculators\StandardPricingCalculator;
use App\Services\Calculators\SubsidizedEcoPricingCalculator;

class OopUnitTestSuite
{
    public function run(SimpleTestRunner $runner): void
    {
        $methods = [
            'testMemberInheritanceAndOverride',
            'testInheritedContactFormatting',
            'testMemberComposition',
            'testWalletEncapsulationAndOperations',
            'testWalletInsufficientBalanceException',
            'testBehavioralWasteCategory',
            'testPricingCalculatorPolymorphism',
            'testTransactionInheritanceAndPolymorphism',
        ];

        foreach ($methods as $method) {
            $runner->runTest($method, function () use ($method, $runner): void {
                $this->{$method}($runner);
            });
        }
    }

    public function testMemberInheritanceAndOverride(SimpleTestRunner $runner): void
    {
        $member = $this->createMember();

        $runner->assert($member instanceof Person, 'Member mewarisi Person');
        $runner->assertEquals('Nasabah Bank Sampah', $member->getRoleName(), 'Member mengimplementasikan method abstrak getRoleName');
    }

    public function testInheritedContactFormatting(SimpleTestRunner $runner): void
    {
        $member = $this->createMember();

        $runner->assertEquals(
            'Ahmad Fauzi (ahmad@mail.com | 08123456789)',
            $member->getFormattedContact(),
            'Member menggunakan method format kontak warisan dari Person'
        );
    }

    public function testMemberComposition(SimpleTestRunner $runner): void
    {
        $member = $this->createMember();

        $runner->assert($member->getWallet() instanceof Wallet, 'Member memiliki Wallet melalui composition');
        $runner->assert($member->getAddress() instanceof Address, 'Member memiliki Address melalui composition');
        $runner->assertEquals(
            'Jl. Mawar 10, Bandung, Jawa Barat 40111',
            $member->getAddress()->getFullAddress(),
            'Member mengakses perilaku Address'
        );
    }

    public function testWalletEncapsulationAndOperations(SimpleTestRunner $runner): void
    {
        $wallet = new Wallet(1, 1, 10000.0, 50);
        $wallet->credit(5000.0, 20);
        $wallet->debit(3000.0);

        $runner->assertEquals(12000.0, $wallet->getBalance(), 'Wallet mengubah saldo melalui credit dan debit');
        $runner->assertEquals(70, $wallet->getEcoPoints(), 'Wallet menambah eco-points melalui credit');
    }

    public function testWalletInsufficientBalanceException(SimpleTestRunner $runner): void
    {
        $wallet = new Wallet(2, 99, 5000.0, 10);
        $exceptionCaught = false;

        try {
            $wallet->debit(20000.0);
        } catch (InsufficientBalanceException $exception) {
            $exceptionCaught = true;
            $runner->assertEquals(99, $exception->getMemberId(), 'Exception menyimpan ID member');
            $runner->assertEquals(15000.0, $exception->getDeficit(), 'Exception menghitung kekurangan saldo');
        }

        $runner->assert($exceptionCaught, 'Wallet menolak debit melebihi saldo');
        $runner->assertEquals(5000.0, $wallet->getBalance(), 'Saldo tidak berubah setelah debit gagal');
    }

    public function testBehavioralWasteCategory(SimpleTestRunner $runner): void
    {
        $category = WasteCategory::METAL;

        $runner->assertEquals(1.5, $category->getMultiplier(), 'Enum kategori memiliki perilaku pengali harga');
        $runner->assertEquals(60, $category->calculateEcoPoints(2.0), 'Enum kategori menghitung eco-points');
        $runner->assert($category->validateWeight(0.5), 'Enum menerima berat di atas batas minimum');
    }

    public function testPricingCalculatorPolymorphism(SimpleTestRunner $runner): void
    {
        $calculators = [
            new StandardPricingCalculator(),
            new SubsidizedEcoPricingCalculator(),
        ];

        foreach ($calculators as $calculator) {
            $runner->assert(
                $calculator instanceof WastePricingCalculatorInterface,
                get_class($calculator) . ' memenuhi kontrak kalkulator'
            );
        }

        $runner->assertEquals(
            15000.0,
            $calculators[0]->calculatePrice(WasteCategory::PLASTIC, 3.0, 4000.0),
            'Kalkulator standar menerapkan pengali kategori'
        );
        $runner->assertEquals(
            16500.0,
            $calculators[1]->calculatePrice(WasteCategory::PLASTIC, 3.0, 4000.0),
            'Kalkulator subsidi menerapkan insentif eco'
        );
    }

    public function testTransactionInheritanceAndPolymorphism(SimpleTestRunner $runner): void
    {
        $deposit = new DepositTransaction(1, 'TRX-DEP-001', 10, 25000.0, 5.0, 100);
        $withdrawal = new WithdrawalTransaction(2, 'TRX-WTH-001', 10, 10000.0, 'CASH');

        $runner->assert($deposit instanceof BaseTransaction, 'DepositTransaction mewarisi BaseTransaction');
        $runner->assert($withdrawal instanceof BaseTransaction, 'WithdrawalTransaction mewarisi BaseTransaction');
        $runner->assertEquals('SETORAN_SAMPAH', $deposit->getTransactionType(), 'Deposit menyediakan perilaku transaksi spesifik');
        $runner->assertEquals('PENARIKAN_SALDO', $withdrawal->getTransactionType(), 'Withdrawal menyediakan perilaku transaksi spesifik');
    }

    private function createMember(): Member
    {
        return new Member(
            1,
            'Ahmad Fauzi',
            'ahmad@mail.com',
            '08123456789',
            'BS-001',
            new Address('Jl. Mawar 10', 'Bandung', 'Jawa Barat', '40111')
        );
    }
}
