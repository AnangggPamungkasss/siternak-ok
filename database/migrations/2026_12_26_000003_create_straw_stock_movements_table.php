<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('straw_stock_balances', function (Blueprint $table) {
            $table->id();
            $table->string('owner_key', 100);
            $table->string('location_type', 30);
            $table->foreignId('regency_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('bull_straw_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('batch_key', 100);
            $table->string('breed', 80);
            $table->integer('quantity')->default(0);
            $table->timestamps();
            $table->unique(['owner_key', 'batch_key'], 'straw_stock_balance_owner_item');
        });

        Schema::create('straw_stock_movements', function (Blueprint $table) {
            $table->id();
            $table->string('movement_type', 30);
            $table->string('source_reference', 191)->nullable()->unique();
            $table->string('from_owner_key', 100)->nullable()->index();
            $table->text('from_label')->nullable();
            $table->foreignId('from_regency_id')->nullable()->constrained('regencies')->nullOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('to_owner_key', 100)->nullable()->index();
            $table->text('to_label')->nullable();
            $table->foreignId('to_regency_id')->nullable()->constrained('regencies')->nullOnDelete();
            $table->foreignId('to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('bull_straw_id')->nullable()->constrained()->nullOnDelete();
            $table->text('bull_straw_label')->nullable();
            $table->string('breed', 80);
            $table->unsignedInteger('quantity');
            $table->foreignId('performed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pregnancy_record_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->foreignId('straw_stock_movement_id')
                ->nullable()
                ->constrained('straw_stock_movements')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pregnancy_records', function (Blueprint $table) {
            $table->dropConstrainedForeignId('straw_stock_movement_id');
        });
        Schema::dropIfExists('straw_stock_movements');
        Schema::dropIfExists('straw_stock_balances');
    }
};
