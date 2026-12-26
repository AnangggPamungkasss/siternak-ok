<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('straw_stock_movements', function (Blueprint $table) {
            $table->string('damage_photo')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('straw_stock_movements', function (Blueprint $table) {
            $table->dropColumn('damage_photo');
        });
    }
};
