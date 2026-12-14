<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('nama_kegiatan', 150)->default('Tanpa nama kegiatan');
            $table->unique(['tanggal', 'nama_kegiatan', 'nip']);
            $table->dropUnique(['tanggal', 'nip']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->unique(['tanggal', 'nip']);
            $table->dropUnique(['tanggal', 'nama_kegiatan', 'nip']);
            $table->dropColumn('nama_kegiatan');
        });
    }
};
