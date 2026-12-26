<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use SplFileObject;

class DistribusiStrawGorontalo2026Seeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call(PenggunaanStrawGorontalo2026Seeder::class);
            $balances = [];
            $add = function ($regency, $name, $breed, $type, $column, $quantity) use (&$balances) {
                $breed = ucfirst(strtolower($breed));
                if ($breed === 'Red angus' || $breed === 'Belgian blue') {
                    $breed = ucwords($breed);
                }
                $key = strtolower("$regency|$name|$breed");
                $balances[$key] ??= [
                    'report_year' => 2026, 'regency' => $regency, 'recipient' => $name,
                    'recipient_type' => $type, 'breed' => $breed === 'Po' ? 'PO' : $breed,
                    'received' => 0, 'historical_usage' => 0,
                ];
                $balances[$key][$column] += $quantity;
            };

            $file = new SplFileObject(database_path('data/distribusi_straw_gorontalo_2026.csv'));
            $file->setCsvControl(',', '"', '');
            $file->fgetcsv();
            $total = 0;
            while (!$file->eof()) {
                $row = $file->fgetcsv();
                if ($row === [null] || $row === false) {
                    continue;
                }
                [, , $regency, $name, $type, $breed, $quantity] = $row;
                $add($regency, $name, $breed, $type, 'received', (int) $quantity);
                $total += (int) $quantity;
            }
            if ($total !== 21140) {
                throw new RuntimeException('Total distribusi tidak sesuai dengan rincian pengeluaran 2026.');
            }

            $usage = DB::table('straw_usage_records')->where('report_year', 2026)
                ->select('regency', 'officer_name', 'breed')->selectRaw('COUNT(*) AS doses')
                ->groupBy('regency', 'officer_name', 'breed')->get();
            foreach ($usage as $item) {
                $add($item->regency, $item->officer_name, $item->breed, 'perorangan', 'historical_usage', $item->doses);
            }
            foreach (array_chunk($balances, 75) as $chunk) {
                DB::table('inseminator_stocks')->upsert($chunk, ['report_year', 'regency', 'recipient', 'breed'], ['received', 'historical_usage']);
            }
        });
    }
}
