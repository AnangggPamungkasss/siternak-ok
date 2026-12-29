<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('non_ib_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('unit', 30);
            $table->string('usage_mode', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('non_ib_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->string('owner_key', 100);
            $table->string('location_type', 30);
            $table->foreignId('regency_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('non_ib_item_id')->constrained('non_ib_items')->restrictOnDelete();
            $table->decimal('quantity', 14, 3)->default(0);
            $table->timestamps();
            $table->unique(['owner_key', 'non_ib_item_id'], 'non_ib_balance_owner_item');
        });

        Schema::create('non_ib_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_type', 30);
            $table->string('from_owner_key', 100)->nullable()->index();
            $table->text('from_label')->nullable();
            $table->foreignId('from_regency_id')->nullable()->constrained('regencies')->nullOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('to_owner_key', 100)->nullable()->index();
            $table->text('to_label')->nullable();
            $table->foreignId('to_regency_id')->nullable()->constrained('regencies')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('non_ib_item_id')->constrained('non_ib_items')->restrictOnDelete();
            $table->decimal('quantity', 14, 3);
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pregnancy_record_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        $now = now();
        DB::table('non_ib_items')->insert([
            ['name' => 'Plastik sheet', 'unit' => 'lembar', 'usage_mode' => 'per_ib', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Glove', 'unit' => 'pasang', 'usage_mode' => 'per_ib', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'N2', 'unit' => 'liter', 'usage_mode' => 'manual', 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('non_ib_stock_movements');
        Schema::dropIfExists('non_ib_stock_balances');
        Schema::dropIfExists('non_ib_items');
    }
};
