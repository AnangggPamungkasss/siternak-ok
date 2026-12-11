<?php

namespace Tests\Feature;

use App\Models\Cow;
use App\Models\Farmer;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InseminatorLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_leaderboard_ranks_by_cr_then_uses_consistent_tie_breakers_and_shows_regency(): void
    {
        $regency = Regency::create(['code' => 'TEST-01', 'name' => 'Kabupaten A']);
        $otherRegency = Regency::create(['code' => 'TEST-02', 'name' => 'Kota B']);

        // A 39% CR performer has the largest service count, but must rank below higher CR performers.
        $this->createPerformance('Eko', $regency, 100, 39, 20);
        // Both have 80% CR; the higher service count takes precedence over CvR.
        $this->createPerformance('Alpha', $regency, 10, 8, 4);
        // Among equal CR and service counts, higher CvR wins; remaining tie goes by region then name.
        $this->createPerformance('Aaron', $otherRegency, 5, 4, 4);
        $this->createPerformance('Aardvark', $regency, 5, 4, 2);
        $this->createPerformance('Bravo', $otherRegency, 5, 4, 4);
        $this->createPerformance('Citra', $otherRegency, 10, 6, 3);
        $this->createPerformance('Dedi', $regency, 10, 4, 2);

        $response = $this->get(route('reports.inseminators'))->assertOk();
        $rows = $response->viewData('inseminatorRecap')->values();

        $this->assertSame(['Alpha', 'Aaron', 'Bravo', 'Aardvark', 'Citra', 'Dedi', 'Eko'], $rows->pluck('officer_name')->all());
        $this->assertSame(['Sangat Baik', 'Sangat Baik', 'Sangat Baik', 'Sangat Baik', 'Baik', 'Cukup', 'Kurang'], $rows->pluck('performance_label')->all());
        $this->assertSame('Kabupaten A', $rows[0]->regency_name);
        $this->assertSame('Kota B', $rows[1]->regency_name);
        $this->assertSame('Kota B', $rows[2]->regency_name);
        $response->assertSee('Kabupaten / Kota')
            ->assertSee('Rekap Inseminator per Kabupaten / Kota')
            ->assertDontSee('Cari Nama Inseminator')
            ->assertSee('Kabupaten A')
            ->assertSee('Kota B')
            ->assertSee('80,00%')
            ->assertSee('CR tertinggi');

        $this->get(route('reports.inseminators.pdf'))
            ->assertOk()
            ->assertSee('Kabupaten A')
            ->assertSee('Kota B')
            ->assertSee('80,00%')
            ->assertSee('Sangat Baik')
            ->assertSee('Kurang');
    }

    private function createPerformance(string $officer, Regency $regency, int $totalIb, int $pregnancies, int $births): void
    {
        $farmer = Farmer::create([
            'nik' => (string) random_int(1000000000000000, 9999999999999999),
            'name' => "Peternak {$officer}",
            'regency_id' => $regency->id,
        ]);
        $cow = Cow::create([
            'cow_nik' => 'LB-' . $regency->id . '-' . $officer,
            'name' => "Sapi {$officer}",
            'breed' => 'Bali',
            'farmer_id' => $farmer->id,
            'regency_id' => $regency->id,
        ]);

        for ($index = 0; $index < $totalIb; $index++) {
            $status = match (true) {
                $index < $births => 'Melahirkan (Selesai)',
                $index < $pregnancies => 'Bunting (PKB 90 Hari)',
                default => 'Gagal/Keguguran',
            };
            $date = now()->subDays($index)->toDateString();

            PregnancyRecord::create([
                'cow_id' => $cow->id,
                'ib_ke' => $index + 1,
                'insemination_date' => $date,
                'day30_date' => now()->addDays(30)->toDateString(),
                'day90_date' => now()->addDays(90)->toDateString(),
                'day245_date' => now()->addDays(245)->toDateString(),
                'estimated_birth_date' => now()->addDays(283)->toDateString(),
                'birth_window_end_date' => now()->addDays(333)->toDateString(),
                'status' => $status,
                'officer_name' => $officer,
            ]);
        }
    }
}
