<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\BullStrawAudit;
use App\Models\Calf;
use App\Models\Cow;
use App\Models\Farmer;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\User;
use App\Models\Village;
use App\Models\StrawStockBalance;
use App\Services\StrawInventory;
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

    public function test_dashboard_distinguishes_ib_cows_services_and_calf_breeds(): void
    {
        $regency = Regency::create(['code' => 'TEST-KPI', 'name' => 'Kabupaten Uji KPI']);
        $farmer = Farmer::create([
            'nik' => '9999999999999999',
            'name' => 'Peternak Uji KPI',
            'regency_id' => $regency->id,
        ]);

        $cows = collect([1, 2])->map(fn($number) => Cow::create([
            'cow_nik' => "TEST-KPI-00{$number}",
            'name' => "Sapi KPI {$number}",
            'breed' => 'Bali',
            'farmer_id' => $farmer->id,
            'regency_id' => $regency->id,
        ]));

        $today = Carbon::today();
        $createPregnancy = function (Cow $cow, int $ibNumber, string $status) use ($today) {
            return PregnancyRecord::create([
                'cow_id' => $cow->id,
                'ib_ke' => $ibNumber,
                'insemination_date' => $today,
                'day30_date' => $today->copy()->addDays(30),
                'day90_date' => $today->copy()->addDays(90),
                'day245_date' => $today->copy()->addDays(245),
                'day270_date' => $today->copy()->addDays(270),
                'estimated_birth_date' => $today->copy()->addDays(283),
                'birth_window_end_date' => $today->copy()->addDays(333),
                'actual_birth_date' => $status === 'Melahirkan (Selesai)' ? $today : null,
                'status' => $status,
                'officer_name' => 'Dashboard KPI Uji',
            ]);
        };

        $createPregnancy($cows[0], 1, 'Gagal/Keguguran');
        $createPregnancy($cows[0], 2, 'Bunting (PKB 90 Hari)');
        $deliveredPregnancy = $createPregnancy($cows[1], 1, 'Melahirkan (Selesai)');

        Calf::create([
            'pregnancy_record_id' => $deliveredPregnancy->id,
            'cow_id' => $cows[1]->id,
            'calf_nik' => 'TEST-KPI-CALF-001',
            'breed' => 'Sapi Gama',
            'gender' => 'Betina',
            'birth_date' => $today,
        ]);

        $this->get('/dashboard?officer_name=Dashboard%20KPI%20Uji')
            ->assertOk()
            ->assertSee('id="kpi-ib-cows">2 ekor', false)
            ->assertSee('id="kpi-ib-services">3 layanan IB', false)
            ->assertSee('id="kpi-active-pregnancies">1</div>', false)
            ->assertSee('id="kpi-delivered-cows">1 ekor', false)
            ->assertSee('id="kpi-success-rate">Keberhasilan: 50,0%', false)
            ->assertSee('Sapi Gama', false)
            ->assertSee('1 ekor');
    }

    public function test_dashboard_selected_regency_shows_scope_and_can_return_to_all_regions(): void
    {
        $this->seed(DatabaseSeeder::class);
        $regency = Regency::firstOrFail();

        $this->get('/dashboard?regency_id=' . $regency->id)
            ->assertOk()
            ->assertSee('Data yang ditampilkan: ' . $regency->name)
            ->assertSee('Tampilkan Semua Wilayah')
            ->assertDontSee('Ringkasan per Kabupaten/Kota');

        $this->get('/dashboard')
            ->assertOk()
            ->assertSee('Ringkasan per Kabupaten/Kota');
    }

    public function test_confirmation_stage_names_match_requested_lifecycle_labels(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->get('/confirmations')->assertRedirect('/login');

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('Konfirmasi 3 Tahap')
            ->assertDontSee('Buka Menu Konfirmasi');

        $operator = User::role('inseminator')->firstOrFail();
        $this->actingAs($operator)->get('/confirmations')
            ->assertOk()
            ->assertSee('Pasca IB')
            ->assertSee('Kebuntingan')
            ->assertSee('Melahirkan dan Pedet');
    }

    public function test_operator_poll_marks_due_stage_two_and_three_reminders(): void
    {
        $this->seed(DatabaseSeeder::class);

        $operator = User::role('inseminator')->firstOrFail();
        $cow = Cow::firstOrFail();
        $today = Carbon::today();

        $stageOne = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'operator_id' => $operator->id,
            'ib_ke' => 19,
            'insemination_date' => $today,
            'day30_date' => $today->copy()->addDays(30),
            'day90_date' => $today,
            'day180_date' => $today->copy()->addDays(90),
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
            'day90_date' => $today->copy(),
            'day180_date' => $today,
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
                'is_due' => true,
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

        $stageOneDelivery = \Illuminate\Support\Facades\DB::table('pregnancy_notification_deliveries')
            ->where('pregnancy_record_id', $stageOne->id)
            ->where('recipient_id', $operator->id)
            ->where('stage', 1)
            ->where('channel', 'browser')
            ->first();
        $this->assertNotNull($stageOneDelivery);

        $deliveryCount = \Illuminate\Support\Facades\DB::table('pregnancy_notification_deliveries')->count();
        $this->actingAs($operator)->getJson('/notifications/poll')->assertOk();
        $this->assertSame($deliveryCount, \Illuminate\Support\Facades\DB::table('pregnancy_notification_deliveries')->count());

        $this->actingAs($operator)
            ->postJson("/notifications/stage/{$stageOneDelivery->id}/ack")
            ->assertOk()
            ->assertJson(['acknowledged' => true]);
        $this->assertDatabaseHas('pregnancy_notification_deliveries', [
            'id' => $stageOneDelivery->id,
            'status' => 'delivered',
        ]);

        $this->actingAs($operator)
            ->get('/confirmations?stage=3')
            ->assertOk()
            ->assertSee('Lewat HPL');
    }

    public function test_pregnancy_controls_advance_at_90_180_270_days_after_seven_day_grace(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cow = Cow::firstOrFail();
        $today = Carbon::today();

        $record = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'insemination_date' => $today->copy()->subDays(96),
            'day30_date' => $today->copy()->subDays(66),
            'day90_date' => $today->copy()->subDays(6),
            'day180_date' => $today->copy()->addDays(84),
            'day245_date' => $today->copy()->addDays(149),
            'day270_date' => $today->copy()->addDays(174),
            'estimated_birth_date' => $today->copy()->addDays(184),
            'birth_window_end_date' => $today->copy()->addDays(234),
            'status' => 'Pasca IB',
        ]);

        $this->assertFalse($record->checkAndAutoAdvance(), 'Belum boleh auto-advance sebelum 7 hari penuh.');
        $record->update(['day90_date' => $today->copy()->subDays(7)]);
        $this->assertTrue($record->fresh()->checkAndAutoAdvance());
        $this->assertSame('Bunting (PKB 90 Hari)', $record->fresh()->status);

        $record->update([
            'day180_date' => $today->copy()->subDays(7),
            'status' => 'Bunting (PKB 90 Hari)',
        ]);
        $this->assertTrue($record->fresh()->checkAndAutoAdvance());
        $this->assertSame('Siap Melahirkan (245 Hari)', $record->fresh()->status);

        $record->update([
            'day270_date' => $today->copy()->subDays(7),
            'status' => 'Siap Melahirkan (245 Hari)',
        ]);
        $this->assertTrue($record->fresh()->checkAndAutoAdvance());
        $this->assertSame('Fase Melahirkan', $record->fresh()->status);
    }

    public function test_exited_cow_stops_monitoring_but_keeps_cow_and_ib_history(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cow = Cow::firstOrFail();
        $today = Carbon::today();
        $record = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'insemination_date' => $today->copy()->subDays(90),
            'day30_date' => $today->copy()->subDays(60),
            'day90_date' => $today,
            'day180_date' => $today->copy()->addDays(90),
            'day245_date' => $today->copy()->addDays(155),
            'day270_date' => $today->copy()->addDays(180),
            'estimated_birth_date' => $today->copy()->addDays(190),
            'birth_window_end_date' => $today->copy()->addDays(240),
            'status' => 'Pasca IB',
        ]);

        $cow->update(['current_status' => 'Dijual', 'exit_date' => $today]);

        $this->assertTrue($cow->fresh()->isExited());
        $this->assertFalse($cow->fresh()->canReceiveNextIb());
        $this->assertFalse($record->fresh()->checkAndAutoAdvance());
        $this->assertFalse(PregnancyRecord::dueForReminder($today)->whereKey($record->id)->exists());

        $adminProv = User::role('admin_provinsi')->firstOrFail();
        $this->actingAs($adminProv)->delete("/cows/{$cow->id}")->assertRedirect("/cows/{$cow->id}");
        $this->assertDatabaseHas('cows', ['id' => $cow->id, 'current_status' => 'Dijual']);
        $this->assertDatabaseHas('pregnancy_records', ['id' => $record->id, 'cow_id' => $cow->id]);

        // Status reproduksi (misal Pasca Melahirkan) tidak boleh dibalikkan manual ke Bunting lewat Edit Sapi
        $deliveredCow = Cow::where('current_status', 'Pasca Melahirkan')->first();
        if ($deliveredCow) {
            $this->actingAs($adminProv)->from("/cows/{$deliveredCow->id}/edit")->put("/cows/{$deliveredCow->id}", [
                'name' => $deliveredCow->name,
                'breed' => $deliveredCow->breed,
                'farmer_id' => $deliveredCow->farmer_id,
                'village_id' => $deliveredCow->village_id,
                'current_status' => 'Bunting (PKB 90 Hari)',
            ])->assertRedirect("/cows/{$deliveredCow->id}/edit")->assertSessionHasErrors('current_status');

            $this->assertSame('Pasca Melahirkan', $deliveredCow->fresh()->current_status);
        }
    }

    public function test_birth_confirmation_requires_and_preserves_the_actual_birth_date(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::role('admin_provinsi')->firstOrFail();
        $cow = Cow::firstOrFail();
        $today = Carbon::today();
        $record = PregnancyRecord::create([
            'cow_id' => $cow->id,
            'insemination_date' => $today->copy()->subDays(281),
            'day30_date' => $today->copy()->subDays(251),
            'day90_date' => $today->copy()->subDays(191),
            'day245_date' => $today->copy()->subDays(36),
            'birth_window_end_date' => $today->copy()->addDays(49),
            'day270_date' => $today->copy()->subDays(11),
            'estimated_birth_date' => $today->copy()->subDay(),
            'status' => 'Fase Melahirkan',
        ]);
        $url = route('pregnancy.update-status', $record);

        $this->actingAs($admin)->get('/confirmations?stage=3&search='.$cow->cow_nik)
            ->assertOk()->assertSee('Tanggal lahir aktual')->assertSee('Kelahiran Gagal');
        $this->from('/confirmations')->put($url, ['action' => 'birth_yes', 'calf_gender' => 'Betina'])
            ->assertSessionHasErrors('actual_birth_date');

        $this->assertSame('Fase Melahirkan', $record->fresh()->status);
        $date = $today->copy()->subDays(2)->toDateString();
        $this->put($url, [
            'action' => 'birth_yes',
            'actual_birth_date' => $date,
            'calf_gender' => 'Betina',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Melahirkan (Selesai)', $record->fresh()->status);
        $calf = $record->calves()->sole();
        $this->assertSame($date, $calf->birth_date->toDateString());
        $this->assertNull($calf->birth_weight);
    }

    public function test_pedet_exports_match_directory_search_and_excel_has_its_own_sheet(): void
    {
        $this->seed(DatabaseSeeder::class);
        $calves = Calf::orderBy('id')->limit(2)->get();
        [$selected, $other] = $calves->all();
        $filters = ['search' => $selected->calf_nik, 'gender' => $selected->gender];

        $this->get(route('calves.index', $filters))->assertOk()
            ->assertSee($selected->calf_nik)->assertDontSee($other->calf_nik);
        $this->get(route('calves.pdf', $filters))->assertOk()
            ->assertSee($selected->calf_nik)->assertDontSee($other->calf_nik);

        $response = $this->get(route('calves.excel', $filters))->assertOk()->assertDownload();
        $file = $response->baseResponse->getFile()->getPathname();
        $archive = new \ZipArchive();
        $this->assertTrue($archive->open($file));
        try {
            $sheet = $archive->getFromName('xl/worksheets/sheet1.xml');
            $this->assertStringContainsString($selected->calf_nik, $sheet);
            $this->assertStringNotContainsString($other->calf_nik, $sheet);
            $this->assertFalse($archive->getFromName('xl/worksheets/sheet2.xml'));
        } finally {
            $archive->close();
            unlink($file);
        }
    }

    public function test_ib_farmer_lookup_finds_a_cow_by_nik_and_excludes_inactive_farmers(): void
    {
        $this->seed(DatabaseSeeder::class);
        $operator = User::role('inseminator')->firstOrFail();
        $cow = Cow::with('farmer')->whereHas('farmer')->firstOrFail();
        $url = route('farmers.search-ib', ['q' => $cow->cow_nik]);

        $this->actingAs($operator)->getJson($url)->assertOk()
            ->assertJsonPath('0.id', $cow->farmer_id)
            ->assertJsonPath('0.cows.0.id', $cow->id)
            ->assertJsonMissingPath('0.phone')
            ->assertJsonMissingPath('0.nik');

        $cow->farmer->update(['is_active' => false]);
        $this->getJson($url)->assertOk()->assertExactJson([]);
    }

    public function test_all_updated_blade_views_render_successfully_across_roles(): void
    {
        $this->seed(DatabaseSeeder::class);

        $publicRoutes = [
            '/', '/login', '/dashboard', '/cows', '/pregnancies',
            '/pregnancies/pdf', '/calves', '/calves/pdf', '/farmers', '/reports', '/reports/pdf',
            '/inseminators', '/inseminators/pdf',
        ];
        foreach ($publicRoutes as $uri) {
            $this->get($uri)->assertStatus(200);
        }
        $this->get('/confirmations')->assertRedirect('/login');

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
        $operator = User::role('inseminator')->first();
        $this->assertNotNull($operator);
        $this->actingAs($operator)->get('/dashboard')->assertStatus(200);
        $this->actingAs($operator)->get('/confirmations')->assertStatus(200);
        $this->actingAs($operator)->get('/cows-create')->assertStatus(200);
        $this->actingAs($operator)->get('/pregnancies')->assertStatus(200);
        $this->actingAs($operator)->get('/straws')->assertStatus(200);
        $this->actingAs($operator)->get('/notifications/poll')->assertStatus(200);

        // Role 2: Admin Kabupaten/Kota (Recorder Dinas — dapat input IB susulan / backdate)
        $adminKab = User::role('admin_kabupaten_kota')->first();
        $this->assertNotNull($adminKab);
        $this->flushSession();
        $this->actingAs($adminKab)->get('/dashboard')->assertStatus(200);
        $this->actingAs($adminKab)->get('/')
            ->assertOk()->assertSee('Input IB Susulan')->assertSee('Laporan Wilayah')
            ->assertDontSee('href="'.route('users.index').'"', false)
            ->assertDontSee('href="'.route('regions.index').'"', false);
        $this->actingAs($adminKab)->get('/cows-create')->assertStatus(200);
        $this->actingAs($adminKab)->get('/pregnancies')->assertStatus(200);
        $this->actingAs($adminKab)->get('/farmers?nik_status=without_nik')->assertStatus(200);

        // Role 1: Admin Provinsi
        $adminProv = User::role('admin_provinsi')->first();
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

        $inseminator = User::role('inseminator')->firstOrFail();
        $adminKab = User::role('admin_kabupaten_kota')->firstOrFail();
        $village = Village::with('district.regency')->firstOrFail();
        $inventory = app(StrawInventory::class);
        $personalSimental = StrawStockBalance::query()
            ->where('owner_key', 'user:'.$inseminator->id)
            ->where('batch_key', StrawInventory::batchKey(null, 'Simental'))->first();
        $inventory->importMovement([
            'movement_type' => 'historical_transfer',
            'source_reference' => 'test:personal-stock:operator:simental',
            'from' => null,
            'to' => StrawInventory::userOwner($inseminator),
            'breed' => 'Simental',
            'quantity' => max(1, 1 - ($personalSimental?->quantity ?? 0)),
        ]);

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
        $this->assertEquals('Pak Anton Sapi 01', $cow->name);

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

        // 3. Petugas berbeda mencatat IB ke-2; nomor urut tetap mengikuti riwayat sapi secara global.
        $secondOperator = User::where('email', 'operator2@siternak.go.id')->firstOrFail();
        $secondOperator->update(['regency_id' => $cow->regency_id]);
        $masterStraw = BullStraw::firstOrFail();
        $masterStraw->update(['stock' => 3]);
        $personalMasterBreed = StrawStockBalance::query()
            ->where('owner_key', 'user:'.$secondOperator->id)
            ->where('batch_key', StrawInventory::batchKey(null, $masterStraw->breed))->first();
        $inventory->importMovement([
            'movement_type' => 'historical_transfer',
            'source_reference' => 'test:personal-stock:operator2:'.$masterStraw->id,
            'from' => null,
            'to' => StrawInventory::userOwner($secondOperator),
            'breed' => $masterStraw->breed,
            'quantity' => max(1, 1 - ($personalMasterBreed?->quantity ?? 0)),
        ]);
        $this->flushSession();
        $this->actingAs($secondOperator)->post('/pregnancy', [
            'cow_id' => $cow->id,
            'insemination_date' => Carbon::today()->subDays(95)->format('Y-m-d'),
            'straw_mode' => 'master',
            'bull_straw_id' => $masterStraw->id,
        ])->assertRedirect("/cows/{$cow->id}");

        $ib2 = $cow->pregnancyRecords()->where('ib_ke', 2)->first();
        $this->assertNotNull($ib2);
        // Hari ke-95 masih dalam masa tenggang sampai hari ke-97.
        $this->assertEquals('Pasca IB', $ib2->status);
        $this->assertEquals($masterStraw->breed, $ib2->straw_rumpun);
        $this->assertEquals($masterStraw->effective_kode_bull, $ib2->straw_kode_bull);
        $this->assertEquals($secondOperator->id, $ib2->operator_id);
        $this->assertSame(3, $masterStraw->fresh()->stock);
        $this->assertTrue($masterStraw->fresh()->is_active);
        $this->assertDatabaseHas('straw_stock_movements', [
            'id' => $ib2->straw_stock_movement_id,
            'bull_straw_id' => $masterStraw->id,
            'notes' => 'Saldo berasal dari stok batch belum tercatat; bull/batch dicatat dari data IB.',
        ]);

        $this->assertDatabaseHas('pregnancy_records', [
            'id' => $ib1->id,
            'ib_ke' => 1,
            'status' => 'Gagal/Keguguran',
        ]);
        $this->actingAs($secondOperator)->get("/cows/{$cow->id}")
            ->assertOk()
            ->assertSee($ib1->straw_identity_label);

        // 4. Filter Tanpa NIK berfungsi pada Daftar Pemilik
        $this->flushSession();
        $this->actingAs($adminKab)->get('/farmers?nik_status=without_nik')->assertStatus(200);

        // 5. B2: Custom straw tanpa Rumpun/Kode Bull/Kode Batch wajib ditolak validasi
        $this->flushSession();
        $this->actingAs($inseminator)->from('/cows-create')->post('/cows', [
            'farmer_mode' => 'existing',
            'farmer_id' => $farmer->id,
            'village_id' => $village->id,
            'breed' => 'Bali',
            'insemination_date' => Carbon::today()->format('Y-m-d'),
            'straw_mode' => 'custom',
            'straw_rumpun' => '',
            'straw_kode_bull' => '',
            'straw_kode_batch' => '',
        ])->assertRedirect('/cows-create')->assertSessionHasErrors(['straw_rumpun', 'straw_kode_bull', 'straw_kode_batch']);

        // 6. D3: Halaman & PDF Kebuntingan memisahkan kolom NIK/Nama Sapi Indukan dengan Rumpun Betina
        $this->get('/pregnancies')->assertOk()->assertSee('Rumpun Betina');
        $this->get('/pregnancies/pdf')->assertOk()->assertSee('Rumpun Betina');
        $this->get('/reports/pdf')->assertOk()->assertSee('Rumpun Betina');
    }

    public function test_confirmation_queue_orders_overdue_today_and_upcoming_without_sending_early_reminders(): void
    {
        $today = Carbon::today();
        $regency = Regency::create(['name' => 'Wilayah Antrean', 'code' => 'UJI-ANTREAN']);
        $farmer = Farmer::create(['name' => 'Pemilik Antrean', 'regency_id' => $regency->id]);
        $records = collect([3, 0, -2, 8])->map(function (int $offset) use ($today, $regency, $farmer) {
            $cow = Cow::create([
                'cow_nik' => 'UJI-ANTREAN-'.$offset,
                'name' => 'Sapi Antrean '.$offset,
                'breed' => 'Bali',
                'farmer_id' => $farmer->id,
                'regency_id' => $regency->id,
                'current_status' => 'Pasca IB',
            ]);
            $target = $today->copy()->addDays($offset);

            return PregnancyRecord::create([
                'cow_id' => $cow->id,
                'insemination_date' => $target->copy()->subDays(90),
                'day30_date' => $target->copy()->subDays(60),
                'day90_date' => $target,
                'day245_date' => $target->copy()->addDays(155),
                'estimated_birth_date' => $target->copy()->addDays(190),
                'birth_window_end_date' => $target->copy()->addDays(240),
                'status' => 'Pasca IB',
            ]);
        });
        [$upcoming, $due, $overdue, $outside] = $records->all();
        $admin = User::factory()->create()->assignRole('admin_provinsi');

        $this->actingAs($admin)->get('/confirmations')->assertOk()
            ->assertSeeInOrder(['id="confirmation-'.$overdue->id.'"', 'id="confirmation-'.$due->id.'"', 'id="confirmation-'.$upcoming->id.'"'], false)
            ->assertSee('Akan Datang')->assertSee('Hari Ini')->assertSee('Lewat Jadwal Kontrol')
            ->assertDontSee('id="confirmation-'.$outside->id.'"', false)
            ->assertDontSee('action="'.route('pregnancy.update-status', $upcoming).'"', false);

        $this->assertFalse(PregnancyRecord::dueForReminder($today)->whereKey($upcoming->id)->exists());
    }

    public function test_straw_search_and_restock_preserve_identity_and_enforce_province_access(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::role('admin_provinsi')->firstOrFail();
        $operator = User::role('inseminator')->firstOrFail();
        $straw = BullStraw::firstOrFail();
        $straw->update(['kode_batch' => 'BATCH-UJI-STOK', 'stock' => 0, 'is_active' => false]);
        $search = route('straws.index', ['search' => $straw->kode_batch]);
        $stockUrl = route('straws.restock', $straw);

        $this->actingAs($operator)->get($search)->assertOk()
            ->assertSee('BATCH-UJI-STOK')->assertDontSee('>Tambah Stok</button>', false);
        $this->patch($stockUrl, ['stock_to_add' => 2])->assertForbidden();

        $this->flushSession();
        $this->actingAs($admin)->get($search)->assertOk()->assertSee('Tambah Stok');
        $this->from($search)->patch($stockUrl, ['stock_to_add' => 0])
            ->assertRedirect($search)->assertSessionHasErrorsIn('restock', ['stock_to_add']);
        $this->from($search)->patch($stockUrl, ['stock_to_add' => 2])->assertRedirect($search);
        $this->assertSame(2, $straw->fresh()->stock);
        $this->assertTrue($straw->fresh()->is_active);
        $this->assertSame('BATCH-UJI-STOK', $straw->fresh()->kode_batch);
        $this->assertSame($straw->code, $straw->fresh()->code);
        $this->assertDatabaseHas('straw_stock_movements', [
            'movement_type' => 'restock',
            'bull_straw_id' => $straw->id,
            'quantity' => 2,
        ]);
    }

    public function test_admin_can_correct_straw_stock_without_overwriting_newer_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::role('admin_provinsi')->firstOrFail());
        $data = ['breed' => 'Bali', 'kode_bull' => 'BALI-KOREKSI', 'kode_batch' => 'K-01'];
        $this->post(route('straws.store'), $data + ['stock' => 100])->assertSessionHasNoErrors();
        $straw = BullStraw::where('kode_bull', 'BALI-KOREKSI')->firstOrFail();
        $url = route('straws.update', $straw);
        $index = route('straws.index', ['search' => 'BALI-KOREKSI']);
        $this->get($index)->assertOk()->assertSee('Stok akhir')->assertSee('name="original_stock"', false);

        $this->put($url, $data + ['original_stock' => 100, 'stock' => 20])->assertSessionHasNoErrors();
        $this->assertSame(20, $straw->fresh()->stock);
        $this->assertDatabaseHas('straw_stock_movements', [
            'movement_type' => 'correction',
            'bull_straw_id' => $straw->id,
            'quantity' => 80,
            'from_owner_key' => 'province',
        ]);
        $audit = BullStrawAudit::latest('id')->firstOrFail();
        $this->assertSame(auth()->id(), $audit->user_id);
        $this->assertSame(['before' => 100, 'after' => 20], $audit->field_changes['stock']);
        $history = route('straws.audits', ['batch' => $straw->id]);
        $this->get($history)->assertOk()->assertSee('Koreksi stok')->assertSee(auth()->user()->name)
            ->assertSee($audit->created_at->timezone('Asia/Makassar')->format('d/m/Y H:i:s').' WITA');
        $this->get($index)->assertViewHas('breedStocks',
            fn ($totals) => (int) $totals->firstWhere('breed', 'Bali')->total_stock === 20);

        $this->put($url, $data + ['original_stock' => 100, 'stock' => 15])->assertSessionHasErrors('stock');
        $this->put($url, $data + ['original_stock' => 20, 'stock' => -1])->assertSessionHasErrors('stock');
        $this->put($url, $data + ['stock' => 0])->assertSessionHasErrors('original_stock');
        $this->put($url, $data + ['original_stock' => 20, 'stock' => ''])->assertSessionHasNoErrors();
        $this->assertSame(20, $straw->fresh()->stock);
        $this->assertDatabaseCount('bull_straw_audits', 2);

        $this->put($url, $data + ['original_stock' => 20, 'stock' => 0])->assertSessionHasNoErrors();
        $this->assertSame(0, $straw->fresh()->stock);
        $this->assertFalse($straw->fresh()->is_active);
        $this->patch(route('straws.restock', $straw), ['stock_to_add' => 3])->assertSessionHasNoErrors();
        $this->put($url, $data + ['notes' => 'Keterangan baru'])->assertSessionHasNoErrors();
        $this->delete(route('straws.destroy', $straw))->assertSessionHasNoErrors();
        $this->get($history)->assertOk()->assertSeeInOrder(['Hapus straw', 'Edit identitas', 'Keterangan baru', 'Tambah stok', 'Koreksi stok', 'Stok awal']);
        $this->flushSession();
        $this->actingAs(User::role('inseminator')->firstOrFail())->get($history)->assertForbidden();
    }

    public function test_straw_stock_is_consumed_one_unit_at_a_time_and_can_be_restocked(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::role('admin_provinsi')->firstOrFail();
        $operator = User::role('inseminator')->firstOrFail();
        $village = Village::firstOrFail();
        $strawData = ['breed' => 'Bali', 'kode_bull' => 'STOK-UJI', 'kode_batch' => 'B-01'];

        $this->actingAs($admin)->post(route('straws.store'), $strawData + ['stock' => -1])
            ->assertSessionHasErrors('stock');
        $this->actingAs($admin)->post(route('straws.store'), $strawData + ['stock' => 2])
            ->assertSessionHasNoErrors();
        $straw = BullStraw::where('kode_bull', 'STOK-UJI')->firstOrFail();
        $this->get(route('straws.index'))->assertOk()->assertViewHas('breedStocks',
            fn ($totals) => (int) $totals->firstWhere('breed', 'Bali')->total_stock === 2);

        $this->flushSession();
        $this->actingAs($admin);
        $ib = [
            'farmer_mode' => 'custom',
            'village_id' => $village->id,
            'breed' => 'Bali',
            'insemination_date' => Carbon::today()->toDateString(),
            'straw_mode' => 'master',
            'bull_straw_id' => $straw->id,
            'redirect_to' => 'dashboard',
        ];

        $this->post(route('cows.store'), $ib + ['custom_farmer_name' => 'Pemilik Stok 1'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, $straw->fresh()->stock);
        $this->assertDatabaseHas('bull_straw_audits', [
            'bull_straw_id' => $straw->id, 'user_id' => $admin->id, 'action' => 'Pemakaian IB',
        ]);
        $firstIb = PregnancyRecord::where('bull_straw_id', $straw->id)->latest('id')->firstOrFail();
        $this->assertDatabaseHas('straw_stock_movements', [
            'id' => $firstIb->straw_stock_movement_id,
            'movement_type' => 'usage',
            'pregnancy_record_id' => $firstIb->id,
        ]);
        $this->assertTrue($straw->fresh()->is_active);

        $this->post(route('cows.store'), $ib + ['custom_farmer_name' => 'Pemilik Stok 2'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, $straw->fresh()->stock);
        $this->assertFalse($straw->fresh()->is_active);

        $this->post(route('cows.store'), $ib + ['custom_farmer_name' => 'Pemilik Stok Habis'])
            ->assertSessionHasErrors('bull_straw_id');
        $this->assertDatabaseMissing('farmers', ['name' => 'Pemilik Stok Habis']);
        $this->assertSame(2, PregnancyRecord::where('bull_straw_id', $straw->id)->count());
        $this->assertSame(0, $straw->fresh()->stock);

        $ib['straw_mode'] = 'custom';
        $ib['straw_rumpun'] = 'Simental';
        $ib['straw_kode_bull'] = 'SIM-CUSTOM-01';
        $ib['straw_kode_batch'] = 'B26-CUST';
        $this->post(route('cows.store'), $ib + ['custom_farmer_name' => 'Pemilik Straw Custom'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(2, PregnancyRecord::where('bull_straw_id', $straw->id)->count());
        $this->assertSame(0, $straw->fresh()->stock);

        $this->flushSession();
        $this->actingAs($admin)->put(route('straws.update', $straw), $strawData + ['stock_to_add' => 4])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, $straw->fresh()->stock);
        $this->assertTrue($straw->fresh()->is_active);
    }

    public function test_demo_mode_lists_active_demo_accounts_for_each_login_portal(): void
    {
        $this->seed(DatabaseSeeder::class);
        config(['app.show_demo_accounts' => true]);
        User::where('email', 'operator2@siternak.go.id')->update(['is_active' => false]);

        $this->get(route('login'))->assertOk()
            ->assertSee('id="demo-account-title-admin_provinsi"', false)
            ->assertViewHas('demoAccounts', fn (array $accounts) =>
                $accounts['admin_provinsi'][0]->email === 'admin@siternak.go.id'
                && $accounts['admin_kabupaten'][0]->email === 'admin.gorontalo@siternak.go.id'
                && $accounts['inseminator'][0]->email === 'operator@siternak.go.id'
                && !collect($accounts['inseminator'])->contains('email', 'operator2@siternak.go.id'));
    }

    public function test_demo_password_is_prefilled_for_matching_local_accounts_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $password = 'Local-Demo-Test-2026';
        config(['app.show_demo_accounts' => true, 'app.demo_account_password' => $password]);
        $account = User::factory()->create([
            'email' => 'demo.provinsi@example.test',
            'password' => $password,
        ])->assignRole('admin_provinsi');

        $this->get(route('login'))->assertOk()->assertDontSee($password);

        $this->app->instance('env', 'local');
        $this->get(route('login'))->assertOk()->assertSee($password)->assertSee('1 Klik Langsung Masuk')
            ->assertViewHas('demoAccounts', fn (array $accounts) => array_keys($accounts) === ['admin_provinsi']);
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->get(route('login'))->assertOk()->assertDontSee($password);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->post(route('login'), ['email' => $account->email, 'password' => $password, 'login_role' => 'admin_provinsi'])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($account);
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
            ->assertSee('LAPORAN LEADERBOARD KINERJA INSEMINATOR (CR TERTINGGI)')
            ->assertSee('TOTAL / RATA-RATA KESELURUHAN');

        $this->get('/inseminators/excel')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        // 4. Halaman login memiliki 3 tab pintu login dan menyembunyikan panel ketika mode demo mati.
        config(['app.show_demo_accounts' => false]);
        $this->get('/login')
            ->assertOk()
            ->assertSee('Admin Provinsi')
            ->assertSee('Admin Kab/Kota')
            ->assertSee('Inseminator')
            ->assertDontSee('id="demo-account-title-admin_provinsi"', false);

        $adminProv = User::role('admin_provinsi')->firstOrFail();
        $adminKab = User::role('admin_kabupaten_kota')->firstOrFail();
        $inseminator = User::role('inseminator')->firstOrFail();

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
