<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('waste_items') && !Schema::hasColumn('waste_items', 'unit')) {
            Schema::table('waste_items', function (Blueprint $table): void {
                $table->string('unit', 32)->default('kg');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('waste_items') && Schema::hasColumn('waste_items', 'unit')) {
            Schema::table('waste_items', function (Blueprint $table): void {
                $table->dropColumn('unit');
            });
        }
    }
};
