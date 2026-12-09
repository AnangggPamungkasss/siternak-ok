<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\Calf;
use App\Models\Cow;
use App\Models\Farmer;
use App\Models\PregnancyRecord;
use App\Models\User;
use App\Models\Village;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_operator_poll_marks_due_stage_two_and_three_reminders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $operator = User::role('operator')->firstOrFail();
        $cow = Cow::firstOrFail();
        $today = Carbon::today();

        $stageOne = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 19,
            'insemination_date' => $today,
            'day30_date' => $today->copy()->addDays(30),
            'day90_date' => $today->copy()->addDays(90),
            'day245_date' => $today->copy()->addDays(245),
            'day270_date' => $today->copy()->addDays(270),
            'estimated_birth_date' => $today->copy()->addDays(283),
            'birth_window_end_date' => $today->copy()->addDays(333),
            'status' => 'Pasca IB',
            'officer_name' => $operator->name,
        ]);

        $stageTwo = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 20,
            'insemination_date' => $today->copy()->subDays(90),
            'day30_date' => $today->copy()->subDays(60),
            'day90_date' => $today,
            'day245_date' => $today->copy()->addDays(155),
            'day270_date' => $today->copy()->addDays(180),
            'estimated_birth_date' => $today->copy()->addDays(193),
            'birth_window_end_date' => $today->copy()->addDays(243),
            'status' => 'Bunting (PKB 90 Hari)',
            'officer_name' => $operator->name,
        ]);

        $stageThree = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 21,
            'insemination_date' => $today->copy()->subDays(270),
            'day30_date' => $today->copy()->subDays(240),
            'day90_date' => $today->copy()->subDays(180),
            'day245_date' => $today->copy()->subDays(25),
            'day270_date' => $today,
            'estimated_birth_date' => $today->copy()->addDays(13),
            'birth_window_end_date' => $today->copy()->addDays(63),
            'status' => 'Fase Melahirkan',
            'officer_name' => $operator->name,
        ]);

        // Sapi Tahap 3 yang sudah lewat birth_window_end_date (> 330 hari) tetap harus muncul sampai dikonfirmasi
        $stageThreeOverdue = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 22,
            'insemination_date' => $today->copy()->subDays(365),
            'day30_date' => $today->copy()->subDays(335),
            'day90_date' => $today->copy()->subDays(275),
            'day245_date' => $today->copy()->subDays(120),
            'day270_date' => $today->copy()->subDays(95),
            'estimated_birth_date' => $today->copy()->subDays(85),
            'birth_window_end_date' => $today->copy()->subDays(35),
            'status' => 'Fase Melahirkan',
            'officer_name' => $operator->name,
        ]);

        $response = $this->actingAs($operator)->getJson('/notifications/poll');

        $response->assertOk()
            ->assertJsonFragment([
                'id' => $stageOne->id,
                'stage' => 1,
                'is_due' => false,
            ])
            ->assertJsonFragment([
                'id' => $stageTwo->id,
                'stage' => 2,
                'is_due' => true,
            ])
            ->assertJsonFragment([
                'id' => $stageThree->id,
                'stage' => 3,
                'is_due' => true,
            ])
            ->assertJsonFragment([
                'id' => $stageThreeOverdue->id,
                'stage' => 3,
                'is_due' => true,
            ]);

        $this->actingAs($operator)
            ->get('/confirmations?stage=3')
            ->assertOk()
            ->assertSee('Lewat HPL');
    }

    public function test_all_updated_blade_views_render_successfully_across_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $publicRoutes = [
            '/', '/login', '/dashboard', '/confirmations', '/cows', '/pregnancies',
            '/pregnancies/pdf', '/calves', '/calves/pdf', '/farmers', '/reports', '/reports/pdf',
            '/inseminators', '/inseminators/pdf',
        ];
        foreach ($publicRoutes as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        // Verifikasi ekspor Excel (.xlsx) valid untuk Rekap & Data Kebuntingan
        $this->get('/reports/excel')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->get('/pregnancies/excel')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->get('/calves/excel')
            ->assertStatus(200)
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $cow = Cow::first();
        $calf = Calf::first();

        if ($cow) {
            $this->get("/cows/{$cow->id}")->assertStatus(200);
        }
        if ($calf) {
            $this->get("/calves/{$calf->id}")->assertStatus(200);
        }

        // Role 3: Inseminator (Mobile-First Dashboard + Input IB lintas kabupaten)
        $operator = User::role('operator')->first();
        $this->assertNotNull($operator);
        $this->actingAs($operator)->get('/dashboard')->assertStatus(200);
        $this->actingAs($operator)->get('/cows-create')->assertStatus(200);
        $this->actingAs($operator)->get('/pregnancies')->assertStatus(200);
        $this->actingAs($operator)->get('/straws')->assertStatus(200);
        $this->actingAs($operator)->get('/notifications/poll')->assertStatus(200);

        // Role 2: Admin Kabupaten/Kota (Recorder Dinas — dapat input IB susulan / backdate)
        $adminKab = User::role('admin')->whereNotNull('regency_id')->first();
        $this->assertNotNull($adminKab);
        $this->flushSession();
        $this->actingAs($adminKab)->get('/dashboard')->assertStatus(200);
        $this->actingAs($adminKab)->get('/cows-create')->assertStatus(200);
        $this->actingAs($adminKab)->get('/pregnancies')->assertStatus(200);
        $this->actingAs($adminKab)->get('/farmers?nik_status=without_nik')->assertStatus(200);

        // Role 1: Admin Provinsi
        $adminProv = User::role('admin')->whereNull('regency_id')->first();
        $this->assertNotNull($adminProv);
        $this->flushSession();
        $this->actingAs($adminProv)->get('/dashboard')->assertStatus(200);
        $this->actingAs($adminProv)->get('/regions')->assertStatus(200);
        $this->actingAs($adminProv)->get('/users')->assertStatus(200);
        $this->actingAs($adminProv)->get('/straws')->assertStatus(200);
    }

    public function test_disnakbun_revision_workflows_custom_farmer_auto_name_custom_straw_backdate_and_ib_ke_2(): void
    {
        $this->seed(DatabaseSeeder::class);

        $inseminator = User::role('operator')->firstOrFail();
        $adminKab = User::role('admin')->whereNotNull('regency_id')->firstOrFail();
        $village = Village::with('district.regency')->firstOrFail();

        // 1. Inseminator input IB dengan Peternak Custom TANPA NIK, Nama Sapi KOSONG (auto "[Nama Pemilik] 1"), Straw Custom (3 kolom), dan Tanggal Inseminasi Backdate
        $backdate = Carbon::today()->subDays(15)->format('Y-m-d');
        $response = $this->actingAs($inseminator)->post('/cows', [
            'farmer_mode' => 'custom',
            'custom_farmer_name' => 'Pak Anton Sapi',
            'custom_farmer_nik' => '',
            'custom_farmer_phone' => '081200001111',
            'village_id' => $village->id,
            'breed' => 'Limosin',
            'name' => '', // Kosong -> otomatis "Pak Anton Sapi 1"
            'insemination_date' => $backdate,
            'straw_mode' => 'custom',
            'straw_rumpun' => 'Simental',
            'straw_kode_bull' => 'SIM-OLD-99',
            'straw_kode_batch' => 'B24-09',
            'straw_producer' => 'Stok Mandiri',
            'redirect_to' => 'dashboard',
        ]);

        $response->assertRedirect('/dashboard');

        $farmer = Farmer::where('name', 'Pak Anton Sapi')->first();
        $this->assertNotNull($farmer);
        $this->assertNull($farmer->nik);

        $cow = Cow::where('farmer_id', $farmer->id)->first();
        $this->assertNotNull($cow);
        $this->assertEquals('Pak Anton Sapi 1', $cow->name);

        $ib1 = $cow->pregnancyRecords()->first();
        $this->assertNotNull($ib1);
        $this->assertEquals(1, $ib1->ib_ke);
        $this->assertEquals('Simental', $ib1->straw_rumpun);
        $this->assertEquals('SIM-OLD-99', $ib1->straw_kode_bull);
        $this->assertEquals('B24-09', $ib1->straw_kode_batch);
        $this->assertTrue($ib1->is_custom_straw);

        // 2. Tandai IB ke-1 Tidak Bunting / Gagal -> siap IB ke-2
        $this->actingAs($inseminator)->put("/pregnancy/{$ib1->id}/update-status", [
            'action' => 'confirm_no',
        ])->assertRedirect();

        $this->assertEquals('Gagal/Keguguran', $ib1->fresh()->status);
        $this->assertTrue($cow->fresh()->canReceiveNextIb());
        $this->assertEquals(2, $cow->fresh()->getNextIbNumber());

        // 3. Input IB Lanjutan (IB ke-2) langsung pada sapi yang sama tanpa input ulang peternak & sapi
        $masterStraw = BullStraw::firstOrFail();
        $this->actingAs($inseminator)->post('/pregnancy', [
            'cow_id' => $cow->id,
            'insemination_date' => Carbon::today()->subDays(95)->format('Y-m-d'),
            'straw_mode' => 'master',
            'bull_straw_id' => $masterStraw->id,
        ])->assertRedirect("/cows/{$cow->id}");

        $ib2 = $cow->pregnancyRecords()->where('ib_ke', 2)->first();
        $this->assertNotNull($ib2);
        // Karena backdate 95 hari (melewati hari 30+3 dan hari 90+3), auto-advance otomatis memajukan ke Bunting Terkonfirmasi
        $this->assertEquals('Siap Melahirkan (245 Hari)', $ib2->status);
        $this->assertEquals($masterStraw->breed, $ib2->straw_rumpun);
        $this->assertEquals($masterStraw->effective_kode_bull, $ib2->straw_kode_bull);

        // 4. Filter Tanpa NIK berfungsi pada Daftar Pemilik
        $this->flushSession();
        $this->actingAs($adminKab)->get('/farmers?nik_status=without_nik')->assertStatus(200);
    }

    public function test_pdf_reports_match_each_menu_and_three_role_login_portals_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        // 1. PDF Data Kebuntingan Sapi Aktif
        $this->get('/pregnancies/pdf')
            ->assertOk()
            ->assertSee('LAPORAN DATA KEBUNTINGAN SAPI AKTIF')
            ->assertSee('Total Sapi Bunting Aktif')
            ->assertSee('Sebaran Rumpun / Ras Sapi Bunting Aktif');

        // 2. PDF Rekapitulasi Kinerja IB, Kebuntingan & Kelahiran (bukan hanya Pedet)
        $this->get('/reports/pdf')
            ->assertOk()
            ->assertSee('LAPORAN REKAPITULASI KINERJA IB, KEBUNTINGAN')
            ->assertSee('Rekapitulasi Per Jenis / Ras Sapi')
            ->assertSee('Rincian Pelayanan Inseminasi Buatan (IB)')
            ->assertSee('TOTAL KESELURUHAN');

        // 3. PDF Khusus Pedet & Kelahiran tetap terpisah di /calves/pdf
        $this->get('/calves/pdf')
            ->assertOk()
            ->assertSee('REKAPITULASI KELAHIRAN ANAK SAPI (PEDET)');

        // 3b. PDF & Excel Leaderboard Inseminator
        $this->get('/inseminators/pdf')
            ->assertOk()
            ->assertSee('LAPORAN LEADERBOARD INSEMINATOR (DATA PELAYANAN IB TERBANYAK)')
            ->assertSee('TOTAL / RATA-RATA KESELURUHAN');

        $this->get('/inseminators/excel')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 4. Halaman login memiliki 3 tab pintu login dan tidak menampilkan blok demo bawah
        $this->get('/login')
            ->assertOk()
            ->assertSee('Admin Provinsi')
            ->assertSee('Admin Kab/Kota')
            ->assertSee('Inseminator')
            ->assertDontSee('3 Role Utama (Contoh Akun Demo)')
            ->assertDontSee('setCredentials');

        $adminProv = User::role('admin')->whereNull('regency_id')->firstOrFail();
        $adminKab = User::role('admin')->whereNotNull('regency_id')->firstOrFail();
        $inseminator = User::role('operator')->firstOrFail();

        $testPassword = 'KataSandiUji-2026';
        foreach ([$adminProv, $adminKab, $inseminator] as $account) {
            $account->update(['password' => $testPassword]);
        }

        // Salah pintu role ditolak
        $this->from('/login')->post('/login', [
            'login_role' => 'admin_provinsi',
            'email' => $inseminator->email,
            'password' => $testPassword,
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        $this->from('/login')->post('/login', [
            'login_role' => 'admin_provinsi',
            'email' => $adminKab->email,
            'password' => $testPassword,
        ])->assertRedirect('/login')->assertSessionHasErrors('email');

        // Login sesuai masing-masing 3 pintu role berhasil
        $this->post('/login', [
            'login_role' => 'admin_provinsi',
            'email' => $adminProv->email,
            'password' => $testPassword,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($adminProv);
        $this->post('/logout');

        $this->post('/login', [
            'login_role' => 'admin_kabupaten',
            'email' => $adminKab->email,
            'password' => $testPassword,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($adminKab);
        $this->post('/logout');

        $this->post('/login', [
            'login_role' => 'inseminator',
            'email' => $inseminator->email,
            'password' => $testPassword,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($inseminator);
    }
}
