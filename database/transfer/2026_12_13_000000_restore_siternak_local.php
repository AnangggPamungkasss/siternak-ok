<?php

use App\Support\LocalSnapshot;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        if (! app()->bound(LocalSnapshot::class)) {
            throw new RuntimeException('Jalankan php artisan ternak:migrasi-lokal untuk membuka paket.');
        }

        app(LocalSnapshot::class)->install();
    }

    public function down(): void
    {
        throw new RuntimeException('Pemulihan data tidak boleh menghapus catatan operasional.');
    }
};
