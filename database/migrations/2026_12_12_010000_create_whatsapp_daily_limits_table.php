<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_daily_limits', function (Blueprint $table) {
            $table->char('phone_hash', 64)->primary();
            $table->date('last_attempt');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_daily_limits');
    }
};
