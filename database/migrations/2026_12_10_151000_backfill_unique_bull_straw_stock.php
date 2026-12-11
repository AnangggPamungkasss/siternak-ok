<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Setiap baris bull_straws adalah satu straw unik.
        // Backfill diperlukan karena kolom stock sebelumnya memakai nilai default 0.
        DB::table('bull_straws')
            ->where('stock', 0)
            ->update(['stock' => 1]);

        DB::table('bull_straws')
            ->where('stock', '<', 0)
            ->update(['stock' => 0]);
    }

    public function down(): void
    {
        // Tidak mengembalikan data straw lama ke stok 0 karena dapat menghapus
        // pemisahan antara straw unik yang belum digunakan dan yang sudah dipakai.
    }
};
