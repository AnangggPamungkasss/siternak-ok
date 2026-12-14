<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->string('nama', 150);
            $table->string('kabupaten', 100);
            $table->string('nip', 18);
            $table->mediumText('tanda_tangan');
            $table->timestamps();
            $table->unique(['tanggal', 'nip']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
