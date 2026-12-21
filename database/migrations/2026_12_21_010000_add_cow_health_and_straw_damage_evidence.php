<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cows', function (Blueprint $table) {
            $table->string('health_status', 20)->nullable();
        });
        Schema::table('bull_straw_audits', function (Blueprint $table) {
            $table->string('damage_photo')->nullable();
            $table->text('damage_reason')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('bull_straw_audits', function (Blueprint $table) {
            $table->dropColumn(['damage_photo', 'damage_reason']);
        });
        Schema::table('cows', function (Blueprint $table) {
            $table->dropColumn('health_status');
        });
    }
};
