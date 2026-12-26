<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SplFileObject;

class PenggunaanStrawGorontalo2026Seeder extends Seeder
{
    public function run(): void
    {
        // Ekspor kolom penggunaan dari sheet "Rekap Nasional Ok", sesuai urutan baris Excel.
        $file = new SplFileObject(database_path('data/penggunaan_straw_gorontalo_2026.csv'));
        $file->setCsvControl(',', '"', '');
        $columns = $file->fgetcsv();
        $count = DB::transaction(function () use ($file, $columns) {
            $count = 0;
            $batch = [];
            while (!$file->eof()) {
                $values = $file->fgetcsv();
                if ($values === [null] || $values === false) {
                    continue;
                }
                $row = array_combine($columns, array_map(fn ($value) => $value === '' ? null : $value, $values));
                if ((int) $row['source_row'] !== $count + 2 || !$row['officer_name']) {
                    throw new RuntimeException('Baris atau nama petugas tidak valid pada rekap penggunaan straw.');
                }
                $batch[] = ['report_year' => 2026] + $row;
                $count++;
                if (count($batch) === 75) {
                    DB::table('straw_usage_records')->upsert($batch, ['report_year', 'source_row']);
                    $batch = [];
                }
            }
            if ($count !== 12642) {
                throw new RuntimeException("Rekap penggunaan straw tidak lengkap ({$count} baris).");
            }
            if ($batch) {
                DB::table('straw_usage_records')->upsert($batch, ['report_year', 'source_row']);
            }

            return $count;
        });

        $this->command?->info("{$count} catatan penggunaan straw Gorontalo tahun 2026 diproses.");
    }
}
