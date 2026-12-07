<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->text('street');
            $table->string('city', 150);
            $table->string('province', 150);
            $table->string('postal_code', 20);
        });

        Schema::create('members', function (Blueprint $table): void {
            $table->id();
            $table->string('member_number', 50)->unique();
            $table->string('name');
            $table->string('email', 191)->unique();
            $table->string('phone_number', 50);
            $table->foreignId('address_id')->constrained('addresses')->cascadeOnDelete();
            $table->dateTime('joined_date');
            $table->string('status', 32)->default('active');
        });

        Schema::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->unique()->constrained('members')->cascadeOnDelete();
            $table->decimal('balance', 15, 2)->default(0);
            $table->integer('eco_points')->default(0);
            $table->dateTime('updated_at');
        });

        Schema::create('waste_items', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category', 32);
            $table->decimal('base_price_per_kg', 15, 2);
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
        });

        Schema::create('transactions', function (Blueprint $table): void {
            $table->id();
            $table->string('transaction_code', 80)->unique();
            $table->string('type', 32);
            $table->foreignId('member_id')->constrained('members');
            $table->decimal('amount', 15, 2);
            $table->decimal('total_weight_kg', 12, 3)->default(0);
            $table->integer('total_eco_points')->default(0);
            $table->string('withdrawal_method', 32)->nullable();
            $table->string('bank_name', 150)->nullable();
            $table->string('account_number', 64)->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 32);
            $table->dateTime('created_at');
        });

        Schema::create('transaction_details', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('transaction_id')->constrained('transactions')->cascadeOnDelete();
            $table->foreignId('waste_item_id')->constrained('waste_items');
            $table->decimal('weight_in_kg', 12, 3);
            $table->decimal('price_per_kg', 15, 2);
            $table->decimal('subtotal', 15, 2);
            $table->integer('eco_points');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaction_details');
        Schema::dropIfExists('transactions');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('members');
        Schema::dropIfExists('addresses');
        Schema::dropIfExists('waste_items');
    }
};
