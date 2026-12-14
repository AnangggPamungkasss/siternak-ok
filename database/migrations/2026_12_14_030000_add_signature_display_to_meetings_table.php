<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->boolean('tampilkan_tanggal_ttd')->default(true);
            $table->boolean('tampilkan_jam_ttd')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('meetings', function (Blueprint $table) {
            $table->dropColumn(['tampilkan_tanggal_ttd', 'tampilkan_jam_ttd']);
        });
    }
};
