<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->string('email', 191)->unique();
                $table->string('password');
                $table->enum('role', ['user', 'admin'])->default('user');
                $table->unsignedBigInteger('member_id')->nullable()->unique();
                $table->timestamps();
            });
        } else {
            if (!Schema::hasColumn('users', 'role')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->enum('role', ['user', 'admin'])->default('user');
                });
            } elseif (DB::getDriverName() === 'mysql' && Schema::getColumnType('users', 'role') !== 'enum') {
                DB::table('users')
                    ->whereNotIn('role', ['user', 'admin'])
                    ->orWhereNull('role')
                    ->update(['role' => 'user']);
                DB::statement("ALTER TABLE users MODIFY `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user'");
            }

            if (!Schema::hasColumn('users', 'member_id')) {
                Schema::table('users', function (Blueprint $table): void {
                    $table->unsignedBigInteger('member_id')->nullable()->unique();
                });
            }
        }

        if (!Schema::hasTable('api_tokens')) {
            Schema::create('api_tokens', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->enum('role', ['user', 'admin']);
                $table->char('token_hash', 64)->unique();
                $table->dateTime('expires_at')->index();
                $table->dateTime('created_at');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('api_tokens');
    }
};
