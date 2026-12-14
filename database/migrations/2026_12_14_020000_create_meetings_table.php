<?php

use Database\Seeders\MeetingSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->string('nama_kegiatan', 150);
            $table->date('tanggal');
            $table->string('lokasi')->nullable();
            $table->boolean('dibuka')->default(false);
            $table->boolean('utama')->nullable()->unique();
            $table->unique(['tanggal', 'nama_kegiatan']);
            $table->timestamps();
        });

        (new MeetingSeeder)->run();
        $now = now();
        foreach (DB::table('attendances')->distinct()->get(['tanggal', 'nama_kegiatan']) as $event) {
            DB::table('meetings')->insertOrIgnore((array) $event + [
                'token' => Str::uuid(), 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('meetings');
    }
};
