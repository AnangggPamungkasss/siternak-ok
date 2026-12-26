<?php

namespace Database\Seeders;

use App\Models\BullStraw;
use App\Models\Regency;
use App\Models\User;
use App\Services\StrawInventory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SplFileObject;

class StrawInventorySeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(fn () => $this->import());
    }

    private function import(): void
    {
        $inventory = app(StrawInventory::class);
        $province = StrawInventory::provinceOwner();
        $opening = new SplFileObject(database_path('data/stock_awal_provinsi_gorontalo_2026.csv'));
        $opening->setCsvControl(',', '"', '');
        $opening->fgetcsv();
        $openingTotal = 0;
        // Saldo master yang sudah ada merupakan bagian dari hitungan fisik gudang.
        $known = BullStraw::query()->where('stock', '>', 0)->lockForUpdate()->get()
            ->groupBy(fn ($straw) => StrawInventory::canonicalBreed($straw->breed));

        while (! $opening->eof()) {
            $row = $opening->fgetcsv();
            if ($row === [null] || $row === false) {
                continue;
            }
            [$breed, $quantity] = $row;
            $quantity = (int) $quantity;
            $openingTotal += $quantity;
            $reference = 'excel-2026:opening:'.Str::slug(Str::lower($breed));
            if (DB::table('straw_stock_movements')->where('source_reference', $reference)->exists()) {
                continue;
            }
            $masterStock = $known->get($breed, collect())->sum('stock');
            if ($masterStock > $quantity) {
                throw new RuntimeException("Stok master {$breed} melebihi saldo awal Excel.");
            }
            $inventory->importMovement([
                'movement_type' => 'opening',
                'source_reference' => $reference,
                'from' => null,
                'to' => $province,
                'breed' => $breed,
                'quantity' => $quantity - $masterStock,
                'notes' => "Saldo awal Excel {$quantity} dosis, termasuk {$masterStock} dosis pada master batch.",
            ]);
        }
        if ($openingTotal !== 40754) {
            throw new RuntimeException('Saldo awal gudang provinsi tidak sesuai dengan rekap Excel 2026.');
        }

        $regions = Regency::query()->get()->keyBy(fn (Regency $regency) => self::normalizeRegion($regency->name));
        $distribution = [];
        $individuals = [];
        $file = new SplFileObject(database_path('data/distribusi_straw_gorontalo_2026.csv'));
        $file->setCsvControl(',', '"', '');
        $file->fgetcsv();

        while (! $file->eof()) {
            $row = $file->fgetcsv();
            if ($row === [null] || $row === false) {
                continue;
            }
            [, , $regionName, $recipientName, $recipientType, $breed, $quantity] = $row;
            $regionKey = self::normalizeRegion($regionName);
            $recipientKey = Str::lower(trim($recipientName));
            $quantity = (int) $quantity;

            if ($regionKey !== '') {
                if (! $regions->has($regionKey)) {
                    throw new RuntimeException("Kabupaten/kota tidak ditemukan pada data distribusi: {$regionName}.");
                }
                $distribution[$regionKey][$breed] = ($distribution[$regionKey][$breed] ?? 0) + $quantity;
            }

            if (strtolower(trim($recipientType)) === 'perorangan') {
                $individuals[$regionKey][$recipientKey] ??= [
                    'name' => trim($recipientName),
                    'region_key' => $regionKey,
                    'breeds' => [],
                ];
                $individuals[$regionKey][$recipientKey]['breeds'][$breed] =
                    ($individuals[$regionKey][$recipientKey]['breeds'][$breed] ?? 0) + $quantity;
            }
        }

        foreach ($distribution as $regionKey => $breeds) {
            $regency = $regions->get($regionKey);
            $regionalOwner = StrawInventory::regencyOwner($regency);
            foreach ($breeds as $breed => $quantity) {
                $inventory->importMovement([
                    'movement_type' => 'historical_transfer',
                    'source_reference' => "excel-2026:province-to-regency:{$regionKey}:".Str::slug(Str::lower($breed)),
                    'from' => $province,
                    'to' => $regionalOwner,
                    'breed' => $breed,
                    'quantity' => $quantity,
                    'notes' => 'Penyaluran historis yang diringkas dari rincian penerima pada workbook DASHBOARD SAPRAS 2026.',
                ]);
            }
        }

        $operatorsByName = [];
        foreach ($individuals as $regionKey => $recipients) {
            foreach ($recipients as $recipient) {
                $matches = User::query()->role('inseminator')
                    ->whereRaw('LOWER(name) = ?', [Str::lower(trim($recipient['name']))])
                    ->get();
                if ($matches->isEmpty()) {
                    throw new RuntimeException("Akun inseminator {$recipient['name']} belum dibuat.");
                }
                if ($matches->count() > 1) {
                    throw new RuntimeException("Ada lebih dari satu akun inseminator bernama {$recipient['name']}.");
                }
                $operator = $matches->first();
                $operatorsByName[Str::lower(trim($recipient['name']))] = $operator;
                $to = StrawInventory::userOwner($operator);
                $from = $regionKey !== ''
                    ? StrawInventory::regencyOwner($regions->get($regionKey))
                    : $province;

                foreach ($recipient['breeds'] as $breed => $quantity) {
                    $inventory->importMovement([
                        'movement_type' => 'historical_transfer',
                        'source_reference' => 'excel-2026:recipient:'.$regionKey.':'.Str::slug($recipient['name'], '.').'@siternak.go.id:'.Str::slug(Str::lower($breed)),
                        'from' => $from,
                        'to' => $to,
                        'breed' => $breed,
                        'quantity' => $quantity,
                        'notes' => $regionKey === ''
                            ? 'Penyaluran historis tanpa kabupaten teridentifikasi; batch tidak tercatat.'
                            : 'Penyaluran historis dari kabupaten/kota; batch tidak tercatat.',
                    ]);
                }
            }
        }

        $usage = new SplFileObject(database_path('data/penggunaan_straw_gorontalo_2026.csv'));
        $usage->setCsvControl(',', '"', '');
        $usage->fgetcsv();
        $historicalUsage = [];
        $unmappedUsage = [];
        while (! $usage->eof()) {
            $row = $usage->fgetcsv();
            if ($row === [null] || $row === false) {
                continue;
            }
            $name = trim($row[1] ?? '');
            $breed = StrawInventory::canonicalBreed($row[6] ?? '');
            if ($name === '' || $breed === '') {
                throw new RuntimeException('Nama inseminator atau rumpun kosong pada rekap penggunaan straw 2026.');
            }
            $operator = $operatorsByName[Str::lower($name)] ?? null;
            if ($operator) {
                $historicalUsage[$operator->id][$breed] ??= ['user' => $operator, 'doses' => 0];
                $historicalUsage[$operator->id][$breed]['doses']++;
            } else {
                $regionName = trim($row[7] ?? '');
                $regionKey = self::normalizeRegion($regionName);
                if ($regionKey !== '' && ! $regions->has($regionKey)) {
                    throw new RuntimeException("Kabupaten/kota tidak ditemukan pada data pemakaian: {$regionName}.");
                }
                $key = hash('sha256', implode('|', [
                    Str::lower($name),
                    $regionKey,
                    Str::lower($breed),
                ]));
                $unmappedUsage[$key] ??= [
                    'name' => $name,
                    'region' => $regionName,
                    'region_key' => $regionKey,
                    'breed' => $breed,
                    'doses' => 0,
                ];
                $unmappedUsage[$key]['doses']++;
            }
        }

        $mapped = collect($historicalUsage)->sum(fn ($breeds) => array_sum(array_column($breeds, 'doses')));
        if ($mapped + array_sum(array_column($unmappedUsage, 'doses')) !== 12642) {
            throw new RuntimeException('Jumlah pemakaian IB tidak sesuai rekap 2026.');
        }

        foreach ($historicalUsage as $breeds) {
            foreach ($breeds as $breed => $usageData) {
                $operator = $usageData['user'];
                $owner = StrawInventory::userOwner($operator);
                $inventory->importMovement([
                    'movement_type' => 'historical_usage',
                    'source_reference' => "excel-2026:usage:{$operator->id}:".Str::slug(Str::lower($breed)),
                    'from' => $owner,
                    'to' => null,
                    'breed' => $breed,
                    'quantity' => $usageData['doses'],
                    'notes' => 'Pemakaian historis dari rekap penggunaan IB 2026; identitas batch tidak tercatat.',
                ]);
            }
        }

        $unmappedUsageDoses = 0;
        foreach ($unmappedUsage as $key => $usageData) {
            $unmappedUsageDoses += $usageData['doses'];
            $regencyId = $regions->get($usageData['region_key'])?->id;
            $inventory->importMovement([
                'movement_type' => 'historical_usage_unmapped',
                'source_reference' => 'excel-2026:usage-unmapped:'.$key,
                'from' => null,
                'to' => null,
                'from_regency_id' => $regencyId,
                'breed' => $usageData['breed'],
                'quantity' => $usageData['doses'],
                'from_label' => 'Belum dipetakan',
                'to_label' => 'Pemakaian historis (saldo tidak diubah)',
                'notes' => "Nama {$usageData['name']} di {$usageData['region']} belum cocok dengan akun penerima distribusi; saldo akun tidak diubah.",
            ]);
        }

        $this->command?->info(
            "Saldo dan mutasi straw 2026 dimuat; batch tanpa kode ditandai belum tercatat. {$unmappedUsageDoses} dosis pemakaian historis belum dipetakan dan tidak mengubah saldo."
        );
    }

    private static function normalizeRegion(?string $name): string
    {
        $name = Str::lower(Str::ascii(trim((string) $name)));
        $name = preg_replace('/^(kabupaten|kab\\.)\\s*/', '', $name);

        return trim($name);
    }
}
