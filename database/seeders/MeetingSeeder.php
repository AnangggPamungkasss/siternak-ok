<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MeetingSeeder extends Seeder
{
    public function run(): void
    {
        $event = [
            'tanggal' => '2026-12-14',
            'nama_kegiatan' => 'SOSIALISASI APLIKASI SITERNAK',
        ];

        if (DB::table('meetings')->where($event)->exists()) {
            return;
        }

        $isDefault = ! DB::table('meetings')->where('utama', true)->exists();
        $now = now();
        DB::table('meetings')->insert($event + [
            'token' => Str::uuid(),
            'utama' => $isDefault ? true : null,
            'dibuka' => $isDefault,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
