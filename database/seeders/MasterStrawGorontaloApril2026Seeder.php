<?php

namespace Database\Seeders;

use App\Models\BullStraw;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterStrawGorontaloApril2026Seeder extends Seeder
{
    private const BULLS = [
        '111118' => ['Uluwatu', 'Bali'],
        '11198' => ['Renon', 'Bali'],
        '116132' => ['Sabala', 'Bali'],
        '111120' => ['Agastya', 'Bali'],
        '114108' => ['Patma', 'Bali'],
        '11197' => ['Sanur', 'Bali'],
        '11292' => ['Grogak', 'Bali'],
        '162138' => ['G Dikman', 'Madura'],
        '161941' => ['Pademawu', 'Madura'],
        '161940' => ['Panaguan', 'Madura'],
    ];

    // Kode bull, kode batch, dosis, tempat kontainer, PTM (%), konsentrasi (juta/dosis).
    private const ROWS = [
        // Lampiran 1
        ['111118', 'XX 0417', 277, '1B', 40, '26,25'],
        ['11198', 'XX 0422', 105, '1B', 40, '26,25'],
        ['111118', 'XX 0422', 328, '1B', 45, '30,00'],
        ['11198', 'XX 0515', 400, '1A', 45, '32,50'],
        ['116132', 'XX 0515', 133, '1A', 50, '26,25'],
        ['116132', 'XX 0522', 145, '1A', 55, '28,75'],
        ['11198', 'XX 0520', 314, '2B', 40, '31,25'],
        ['116132', 'VV 0418', 85, '2B', 45, '25,00'],
        ['111120', 'TT 0804', 168, '2B', 40, '25,00'],
        ['114108', 'XX 0509', 100, '2B', 40, '31,25'],
        ['114108', 'XX 0520', 77, '2A', 40, '31,25'],
        ['116132', 'XX 0520', 167, '2A', 45, '36,25'],
        ['11198', 'XX 0522', 209, '2A', 45, '26,25'],
        ['11197', 'XX 0522', 64, '2A', 45, '27,50'],
        ['11197', 'XX 0520', 73, '2A', 45, '52,50'],
        ['116132', 'XX 0603', 467, '3B', 45, '33,75'],
        ['11197', 'XX 0603', 249, '3B', 40, '25,00'],
        ['116132', 'WW 1104', 539, '3A', 50, '35,00'],
        ['11292', 'WW 1107', 80, '3A', 40, '29,38'],
        ['11292', 'WW 1107', 25, '3A', 40, '29,38'],
        ['116132', 'WW 1009', 612, '4B', 50, '29,38'],
        ['116132', 'WW 1001', 69, '4B', 45, '27,50'],
        ['11198', 'XX 0425', 265, '4A', 45, '26,25'],
        ['111118', 'XX 0425', 317, '4A', 40, '30,00'],
        ['114108', 'XX 0425', 113, '4A', 40, '35,00'],
        ['111118', 'XX 0605', 445, '5B', 45, '30,00'],
        ['11198', 'XX 0605', 148, '5B', 55, '36,25'],
        ['11197', 'XX 0605', 106, '5B', 50, '25,00'],
        ['114108', 'XX 0605', 410, '5A', 40, '35,00'],
        ['111118', 'XX 0610', 318, '5A', 40, '35,00'],
        ['11198', 'XX 0610', 386, '6B', 45, '26,25'],
        ['114108', 'XX 0610', 157, '6B', 40, '28,75'],
        ['114108', 'XX 0612', 99, '6B', 40, '31,25'],
        ['111118', 'XX 0612', 40, '6B', 40, '25,00'],
        // Lampiran 2
        ['111118', 'XX 0612', 156, '6A', 40, '25,00'],
        ['116132', 'XX 0612', 276, '6A', 45, '30,00'],
        ['11198', 'XX 0612', 314, '6A', 45, '25,00'],
        ['116132', 'WW 0807', 330, '7B', 50, '25,00'],
        ['116132', 'WW 1015', 133, '7B', 45, '28,75'],
        ['116132', 'XX 0509', 203, '7B', 40, '27,50'],
        ['116132', 'WW 0710', 323, '7A', 50, '25,00'],
        ['114108', 'WW 0509', 17, '7A', 45, '28,75'],
        ['11198', 'XX 0509', 217, '7A', 40, '36,25'],
        ['116132', 'WW 0923', 76, '7A', 40, '30,00'],
        ['111118', 'WW 1031', 396, '8B', 45, '28,13'],
        ['11198', 'WW 1031', 69, '8B', 55, '27,30'],
        ['162138', 'XX 1118', 3, '8B', 45, '38,75'],
        ['162138', 'XX 1229', 69, '8B', 45, '29,00'],
        ['161941', 'XX 1114', 423, '8A', 45, '25,00'],
        ['161940', 'XX 1114', 280, '8A', 45, '38,75'],
        ['161940', 'XX 1114', 28, '9B', 45, '38,75'],
        ['161940', 'XX 1202', 223, '9B', 45, '36,25'],
        ['162138', 'XX 1205', 19, '9B', 45, '36,25'],
        ['161941', 'XX 1202', 231, '9B', 45, '35,00'],
        ['161941', 'XX 1229', 50, '9B', 40, '36,00'],
        ['161940', 'XX 1118', 205, '9A', 40, '33,75'],
        ['161941', 'XX 1118', 197, '9A', 45, '33,75'],
        ['161940', 'XX 1229', 157, '9A', 45, '43,00'],
        ['162138', 'XX 1205', 115, '9A', 45, '36,25'],
    ];

    public function run(): void
    {
        $batches = [];
        foreach (self::ROWS as $index => [$bull, $batch, $quantity, $container, $ptm, $concentration]) {
            $code = "GOR-202604-{$bull}-".str_replace(' ', '', $batch);
            if (!isset($batches[$code])) {
                [$name, $breed] = self::BULLS[$bull];
                $batches[$code] = [
                    'kode_bull' => $bull,
                    'kode_batch' => $batch,
                    'bull_name' => $name,
                    'breed' => $breed,
                    'producer' => null,
                    'is_active' => true,
                    'stock' => 0,
                    'notes' => 'Penyerahan semen beku Provinsi Gorontalo, April 2026.',
                ];
            }

            $source = $index < 34 ? '1 no. '.($index + 1) : '2 no. '.($index - 33);
            $batches[$code]['stock'] += $quantity;
            $batches[$code]['notes'] .= "\nLampiran {$source}, kontainer {$container}, {$quantity} dosis, PTM {$ptm}%, konsentrasi {$concentration} juta/dosis.";
        }

        $created = DB::transaction(function () use ($batches) {
            $created = 0;
            foreach ($batches as $code => $attributes) {
                $straw = BullStraw::firstOrCreate(['code' => $code], $attributes);
                if ($straw->wasRecentlyCreated) {
                    $created++;
                }
            }

            return $created;
        });

        $this->command?->info("{$created} batch baru dari ".count($batches).' batch kiriman April 2026.');
    }
}
