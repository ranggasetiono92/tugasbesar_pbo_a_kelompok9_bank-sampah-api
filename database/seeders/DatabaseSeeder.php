<?php

namespace Database\Seeders;

use App\Storage\DatabaseManager;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (config('database.default') === 'mysql') {
            $importedRows = DatabaseManager::importSqliteData(
                base_path('storage/database/bank_sampah.sqlite')
            );

            if ($importedRows === null) {
                $this->command?->warn('Database MySQL sudah berisi data; impor dari SQLite dilewati.');
                return;
            }

            if ($importedRows > 0) {
                $this->command?->info("{$importedRows} baris data SQLite berhasil disalin ke MySQL.");
                return;
            }
        }

        DatabaseManager::runSeeders();
    }
}
