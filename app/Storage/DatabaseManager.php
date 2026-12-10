<?php

namespace App\Storage;

use PDO;
use PDOException;

/**
 * Class DatabaseManager
 * 
 * Pengelola koneksi basis data SQLite atau MySQL untuk persistence data.
 * Memenuhi kebutuhan penyimpanan backend (storage) lengkap dengan migrasi dan dummy seeder.
 */
class DatabaseManager
{
    private static ?PDO $instance = null;
    private static string $dbPath = __DIR__ . '/../../storage/database/bank_sampah.sqlite';
    private static ?array $connectionConfig = null;

    public static function setDatabasePath(string $path): void
    {
        self::$dbPath = $path;
        self::$connectionConfig = [
            'driver' => 'sqlite',
            'database' => $path,
        ];
        self::$instance = null;
    }

    public static function setConnectionConfig(array $config): void
    {
        self::$connectionConfig = $config;
        self::$instance = null;
    }

    public static function getConnection(): PDO
    {
        if (self::$instance === null) {
            $config = self::$connectionConfig ?? [
                'driver' => 'sqlite',
                'database' => self::$dbPath,
            ];
            $driver = $config['driver'] ?? 'sqlite';

            try {
                if ($driver === 'mysql') {
                    $dsn = sprintf(
                        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
                        $config['host'] ?? '127.0.0.1',
                        $config['port'] ?? 3306,
                        $config['database'],
                        $config['charset'] ?? 'utf8mb4'
                    );
                    self::$instance = new PDO($dsn, $config['username'] ?? null, $config['password'] ?? null, [
                        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                        PDO::ATTR_EMULATE_PREPARES => false,
                    ]);
                } elseif ($driver === 'sqlite') {
                    $dbPath = $config['database'] ?? self::$dbPath;
                    $dir = dirname($dbPath);
                    if (!is_dir($dir)) {
                        mkdir($dir, 0777, true);
                    }

                    self::$instance = new PDO('sqlite:' . $dbPath);
                    self::$instance->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                    self::$instance->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
                    self::$instance->exec('PRAGMA foreign_keys = ON;');
                } else {
                    throw new \RuntimeException("Driver database '{$driver}' belum didukung.");
                }
            } catch (PDOException $e) {
                throw new \RuntimeException(
                    "Gagal menghubungkan ke database {$driver}: " . $e->getMessage(),
                    (int) $e->getCode(),
                    $e
                );
            }
        }

        return self::$instance;
    }

    /**
     * Menjalankan migrasi pembuatan tabel-tabel utama bank sampah.
     */
    public static function runMigrations(): void
    {
        if ((self::$connectionConfig['driver'] ?? 'sqlite') !== 'sqlite') {
            throw new \LogicException('Gunakan migration Laravel untuk membuat skema MySQL.');
        }

        $pdo = self::getConnection();

        $sql = "
        CREATE TABLE IF NOT EXISTS addresses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            street TEXT NOT NULL,
            city TEXT NOT NULL,
            province TEXT NOT NULL,
            postal_code TEXT NOT NULL
        );

        CREATE TABLE IF NOT EXISTS members (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_number TEXT UNIQUE NOT NULL,
            name TEXT NOT NULL,
            email TEXT UNIQUE NOT NULL,
            phone_number TEXT NOT NULL,
            address_id INTEGER NOT NULL,
            joined_date TEXT NOT NULL,
            status TEXT DEFAULT 'active',
            FOREIGN KEY (address_id) REFERENCES addresses(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS wallets (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            member_id INTEGER UNIQUE NOT NULL,
            balance REAL DEFAULT 0.0,
            eco_points INTEGER DEFAULT 0,
            updated_at TEXT NOT NULL,
            FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
        );

        CREATE TABLE IF NOT EXISTS waste_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            category TEXT NOT NULL,
            base_price_per_kg REAL NOT NULL,
            unit TEXT NOT NULL DEFAULT 'kg',
            is_active INTEGER DEFAULT 1,
            description TEXT
        );

        CREATE TABLE IF NOT EXISTS transactions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_code TEXT UNIQUE NOT NULL,
            type TEXT NOT NULL,
            member_id INTEGER NOT NULL,
            amount REAL NOT NULL,
            total_weight_kg REAL DEFAULT 0.0,
            total_eco_points INTEGER DEFAULT 0,
            withdrawal_method TEXT,
            bank_name TEXT,
            account_number TEXT,
            notes TEXT,
            status TEXT NOT NULL,
            created_at TEXT NOT NULL,
            FOREIGN KEY (member_id) REFERENCES members(id)
        );

        CREATE TABLE IF NOT EXISTS transaction_details (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            transaction_id INTEGER NOT NULL,
            waste_item_id INTEGER NOT NULL,
            weight_in_kg REAL NOT NULL,
            price_per_kg REAL NOT NULL,
            subtotal REAL NOT NULL,
            eco_points INTEGER NOT NULL,
            FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
            FOREIGN KEY (waste_item_id) REFERENCES waste_items(id)
        );
        ";

        $pdo->exec($sql);
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                member_id INTEGER UNIQUE,
                created_at TEXT,
                updated_at TEXT
            );

            CREATE TABLE IF NOT EXISTS admins (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                created_at TEXT,
                updated_at TEXT
            );

            CREATE TABLE IF NOT EXISTS api_tokens (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                account_id INTEGER NOT NULL,
                account_type TEXT NOT NULL CHECK (account_type IN ('user', 'admin')),
                token_hash TEXT NOT NULL UNIQUE,
                expires_at TEXT NOT NULL,
                created_at TEXT NOT NULL
            );
        ");
    }

    public static function importSqliteData(string $sourcePath): ?int
    {
        if (!is_file($sourcePath)) {
            return 0;
        }

        $tables = [
            'addresses',
            'members',
            'wallets',
            'waste_items',
            'transactions',
            'transaction_details',
        ];
        $target = self::getConnection();

        foreach ($tables as $table) {
            if ((int) $target->query("SELECT COUNT(*) FROM `{$table}`")->fetchColumn() > 0) {
                return null;
            }
        }

        $source = new PDO('sqlite:' . $sourcePath, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $target->beginTransaction();

        try {
            $imported = 0;
            foreach ($tables as $table) {
                $rows = $source->query("SELECT * FROM `{$table}` ORDER BY id ASC")->fetchAll();
                if ($rows === []) {
                    continue;
                }

                $columns = array_keys($rows[0]);
                $columnList = implode(', ', array_map(
                    static fn (string $column): string => "`{$column}`",
                    $columns
                ));
                $placeholders = implode(', ', array_fill(0, count($columns), '?'));
                $insert = $target->prepare(
                    "INSERT INTO `{$table}` ({$columnList}) VALUES ({$placeholders})"
                );

                foreach ($rows as $row) {
                    $insert->execute(array_values($row));
                    $imported++;
                }
            }

            $target->commit();

            return $imported;
        } catch (\Throwable $exception) {
            if ($target->inTransaction()) {
                $target->rollBack();
            }

            throw $exception;
        }
    }

    /**
     * Mengisi data awal (Dummy Seeders) khas Bank Sampah di Indonesia.
     * Tidak menggunakan dataset instan internet, murni dirancang sendiri.
     */
    public static function runSeeders(): void
    {
        $pdo = self::getConnection();
        $pdo->beginTransaction();

        try {
            $items = [
                ['Botol Plastik PET Bening (Air Mineral)', 'plastic', 4500.0, 1, 'Botol plastik minuman bersih tanpa label dan tutup.'],
                ['Gelas Plastik Cup PP / Sablon', 'plastic', 3000.0, 1, 'Gelas bekas minuman teh/kopi siap saji.'],
                ['Kardus Bekas Cokelat Box', 'paper', 2200.0, 1, 'Kardus cokelat tebal dalam kondisi kering dan dilipat rapi.'],
                ['Kertas HVS & Arsip Kantor', 'paper', 2800.0, 1, 'Kertas putih bekas print atau fotokopi, tidak basah.'],
                ['Kaleng Minuman Aluminium', 'metal', 14000.0, 1, 'Kaleng soda/larutan aluminium ringan berharga tinggi.'],
                ['Besi Tua & Logam Rongsok', 'metal', 6000.0, 1, 'Besi tua bangunan, paku, atau lempengan besi.'],
                ['Botol Kaca Kecap / Sirup', 'glass', 1200.0, 1, 'Botol kaca beling utuh tidak pecah.'],
                ['Kompos Daun Kering Organik', 'organic', 800.0, 1, 'Sampah daun dan sisa organik kering terpilah untuk pupuk.'],
                ['Minyak Jelantah Dapur (UCO)', 'plastic', 7500.0, 0, 'Sedang nonaktif sementara karena tangki penampung penuh.'],
            ];

            $findItem = $pdo->prepare("SELECT id FROM waste_items WHERE name = ? LIMIT 1");
            $stmtItem = $pdo->prepare("
                INSERT INTO waste_items (name, category, base_price_per_kg, is_active, description)
                VALUES (?, ?, ?, ?, ?)
            ");
            foreach ($items as $item) {
                $findItem->execute([$item[0]]);
                if ($findItem->fetchColumn() === false) {
                    $stmtItem->execute($item);
                }
            }

            $membersData = [
                [
                    'name' => 'Budi Santoso',
                    'email' => 'budi.santoso@warga.id',
                    'phone' => '081234567890',
                    'street' => 'Jl. Kenanga No. 14, RT 03/RW 02',
                    'city' => 'Bandung',
                    'province' => 'Jawa Barat',
                    'postal' => '40123',
                    'member_num' => 'BS-2026-001',
                    'balance' => 85000.0,
                    'points' => 120,
                ],
                [
                    'name' => 'Siti Aminah',
                    'email' => 'siti.aminah@warga.id',
                    'phone' => '082198765432',
                    'street' => 'Gg. Melati No. 8, RT 01/RW 04',
                    'city' => 'Bandung',
                    'province' => 'Jawa Barat',
                    'postal' => '40124',
                    'member_num' => 'BS-2026-002',
                    'balance' => 142500.0,
                    'points' => 310,
                ],
                [
                    'name' => 'Hendro Prasetyo',
                    'email' => 'hendro.prasetyo@warga.id',
                    'phone' => '085711223344',
                    'street' => 'Komplek Asri Blok C-22',
                    'city' => 'Cimahi',
                    'province' => 'Jawa Barat',
                    'postal' => '40511',
                    'member_num' => 'BS-2026-003',
                    'balance' => 25000.0,
                    'points' => 45,
                ],
            ];

            $findMember = $pdo->prepare("SELECT id FROM members WHERE email = ? LIMIT 1");
            $findWallet = $pdo->prepare("SELECT id FROM wallets WHERE member_id = ? LIMIT 1");
            $stmtAddr = $pdo->prepare("INSERT INTO addresses (street, city, province, postal_code) VALUES (?, ?, ?, ?)");
            $stmtMem = $pdo->prepare("INSERT INTO members (member_number, name, email, phone_number, address_id, joined_date, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
            $stmtWal = $pdo->prepare("INSERT INTO wallets (member_id, balance, eco_points, updated_at) VALUES (?, ?, ?, ?)");

            foreach ($membersData as $m) {
                $findMember->execute([$m['email']]);
                $memberId = $findMember->fetchColumn();
                if ($memberId === false) {
                    $stmtAddr->execute([$m['street'], $m['city'], $m['province'], $m['postal']]);
                    $addrId = (int) $pdo->lastInsertId();

                    $now = date('Y-m-d H:i:s');
                    $stmtMem->execute([$m['member_num'], $m['name'], $m['email'], $m['phone'], $addrId, $now]);
                    $memberId = (int) $pdo->lastInsertId();
                } else {
                    $memberId = (int) $memberId;
                    $now = date('Y-m-d H:i:s');
                }

                $findWallet->execute([$memberId]);
                if ($findWallet->fetchColumn() === false) {
                    $stmtWal->execute([$memberId, $m['balance'], $m['points'], $now]);
                }
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
