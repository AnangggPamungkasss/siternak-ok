<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\Cow;
use App\Models\District;
use App\Models\NonIbItem;
use App\Models\NonIbStockBalance;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\StrawProposal;
use App\Models\StrawStockBalance;
use App\Models\StrawStockMovement;
use App\Models\User;
use App\Models\Village;
use App\Services\NonIbInventory;
use App\Services\StrawInventory;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\StrawInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class StrawInventoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_moves_from_province_to_regencies_and_inseminators_then_decreases_on_ib(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $north = Regency::create(['code' => 'UJI-GU', 'name' => 'Kabupaten Gorontalo Utara']);
        $city = Regency::create(['code' => 'UJI-KG', 'name' => 'Kota Gorontalo']);
        $provinceAdmin = User::factory()->create()->assignRole('admin_provinsi');
        $northAdmin = User::factory()->create(['regency_id' => $north->id])->assignRole('admin_kabupaten_kota');
        $reza = User::factory()->create(['name' => 'Reza', 'regency_id' => $north->id])->assignRole('inseminator');
        $ratna = User::factory()->create(['name' => 'Ratna', 'regency_id' => $north->id])->assignRole('inseminator');
        $inventory = app(StrawInventory::class);

        $inventory->importMovement([
            'movement_type' => 'opening',
            'source_reference' => 'test:opening:bali',
            'from' => null,
            'to' => StrawInventory::provinceOwner(),
            'breed' => 'Bali',
            'quantity' => 1000,
        ]);

        $provinceBalance = StrawStockBalance::query()->where('owner_key', 'province')->sole();
        $this->actingAs($provinceAdmin)->get(route('straws.distribution'))->assertOk()
            ->assertSee('Usulan distribusi straw');
        $this->post('/straws/distribusi/kabupaten')->assertNotFound();
        $kabid = User::factory()->create()->assignRole('kabid');
        $head = User::factory()->create()->assignRole('kepala_dinas');
        $cityAdmin = User::factory()->create(['regency_id' => $city->id])->assignRole('admin_kabupaten_kota');
        $cityOperator = User::factory()->create(['regency_id' => $city->id])->assignRole('inseminator');

        foreach ([[$northAdmin, $reza, 200], [$cityAdmin, $cityOperator, 800]] as [$applicant, $recipient, $allocation]) {
            $this->actingAs($applicant)->get(route('straws.proposals'))->assertOk()
                ->assertSee('Ajukan permintaan')
                ->assertSee('Salin kebutuhan kartu sebelumnya');
            $this->post(route('straws.proposals.store'), [
                'items' => [['operator_id' => $recipient->id, 'breed' => 'Bali', 'quantity' => $allocation + 20]],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $proposal = StrawProposal::where('regency_id', $applicant->regency_id)->sole();
            $url = route('straws.proposals.process', $proposal);
            $this->actingAs($head)->post($url, ['action' => 'approve'])->assertStatus(409);
            $this->actingAs($provinceAdmin)->post($url, ['action' => 'verify', 'allocated' => [$allocation + 21]])->assertSessionHasErrors('allocated');
            $before = $provinceBalance->fresh()->quantity;
            $this->post($url, ['action' => 'verify', 'allocated' => [$allocation]])->assertRedirect()->assertSessionHasNoErrors();
            $this->actingAs($kabid)->get(route('straws.proposals'))->assertOk()->assertSee('Paraf Kabid');
            $this->post($url, ['action' => 'initial'])->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($before, $provinceBalance->fresh()->quantity);
            $this->actingAs($head)->post($url, ['action' => 'approve'])->assertRedirect()->assertSessionHasNoErrors();
            $this->post($url, ['action' => 'approve'])->assertStatus(409);
            $this->assertEquals($allocation + 20, $proposal->fresh()->items[0]['quantity']);
        }

        $northBalance = StrawStockBalance::query()->where('owner_key', 'regency:'.$north->id)->sole();
        $cityBalance = StrawStockBalance::query()->where('owner_key', 'regency:'.$city->id)->sole();
        $this->actingAs($northAdmin)->get(route('straws.distribution'))->assertOk()
            ->assertSee('Salurkan stok kabupaten/kota ke inseminator');
        $this->post(route('straws.distribution.inseminator'), [
            'operator_id' => $reza->id,
            'stock_item' => 'balance:'.$northBalance->id,
            'quantity' => 100,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($northAdmin)->post(route('straws.distribution.inseminator'), [
            'operator_id' => $ratna->id,
            'stock_item' => 'balance:'.$northBalance->id,
            'quantity' => 100,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->post(route('straws.distribution.inseminator'), [
            'operator_id' => $reza->id,
            'stock_item' => 'balance:'.$northBalance->id,
            'quantity' => 1,
        ])->assertSessionHasErrors('stock_item');

        $nonIbInventory = app(NonIbInventory::class);
        $perIbItems = NonIbItem::query()->whereIn('name', ['Plastik sheet', 'Glove'])->get()->keyBy('name');
        foreach ($perIbItems as $item) {
            $nonIbInventory->restock($item, 20, $provinceAdmin);
            $nonIbInventory->transferFromProvince($north->id, $item->id, 20, $provinceAdmin);
            $nonIbInventory->transferFromRegency($reza->id, $item->id, 10, $northAdmin);
            $nonIbInventory->transferFromRegency($ratna->id, $item->id, 10, $northAdmin);
        }

        $recordIb = function (User $operator, Regency $regency, string $prefix) use ($perIbItems): PregnancyRecord {
            $district = District::create([
                'code' => 'UJI-'.$prefix,
                'name' => 'Kecamatan '.$prefix,
                'regency_id' => $regency->id,
            ]);
            $village = Village::create([
                'district_id' => $district->id,
                'code' => '2001',
                'name' => 'Desa '.$prefix,
            ]);
            $this->actingAs($operator)->post(route('cows.store'), [
                'farmer_mode' => 'custom',
                'custom_farmer_name' => 'Peternak '.$prefix,
                'village_id' => $village->id,
                'breed' => 'Bali',
                'insemination_date' => Carbon::today()->toDateString(),
                'straw_mode' => 'custom',
                'straw_rumpun' => 'Bali',
                'straw_kode_bull' => 'BALI-UJI',
                'straw_kode_batch' => 'BELUM-TERCATAT',
                'supply_usage' => [
                    $perIbItems['Plastik sheet']->id => 1,
                    $perIbItems['Glove']->id => 2,
                ],
                'redirect_to' => 'dashboard',
            ])->assertRedirect(route('dashboard'))->assertSessionHasNoErrors();

            return PregnancyRecord::query()->where('operator_id', $operator->id)->sole();
        };

        $rezaIb = $recordIb($reza, $north, 'REZA');
        $ratnaIb = $recordIb($ratna, $north, 'RATNA');

        $this->assertSame(0, $provinceBalance->fresh()->quantity);
        $this->assertSame(0, $northBalance->fresh()->quantity);
        $this->assertSame(800, $cityBalance->fresh()->quantity);
        $this->assertSame(99, StrawStockBalance::query()->where('owner_key', 'user:'.$reza->id)->sole()->quantity);
        $this->assertSame(99, StrawStockBalance::query()->where('owner_key', 'user:'.$ratna->id)->sole()->quantity);
        $this->assertDatabaseHas('straw_stock_movements', [
            'id' => $rezaIb->straw_stock_movement_id,
            'movement_type' => 'usage',
            'from_user_id' => $reza->id,
            'quantity' => 1,
            'pregnancy_record_id' => $rezaIb->id,
        ]);
        $this->assertDatabaseHas('straw_stock_movements', [
            'id' => $ratnaIb->straw_stock_movement_id,
            'movement_type' => 'usage',
            'from_user_id' => $ratna->id,
            'quantity' => 1,
            'pregnancy_record_id' => $ratnaIb->id,
        ]);

        $inventory->consumeForInsemination($reza, 'Bali', null, $reza);
        $this->assertSame(98, StrawStockBalance::where('user_id', $reza->id)->sole()->quantity);
        $this->assertSame(99, StrawStockBalance::where('user_id', $ratna->id)->sole()->quantity);
        $this->assertSame(997, (int) StrawStockBalance::sum('quantity'));
        foreach ([$reza, $ratna] as $operator) {
            $record = $operator->id === $reza->id ? $rezaIb : $ratnaIb;
            $this->assertSame('9.000', NonIbStockBalance::query()->where('owner_key', 'user:'.$operator->id)
                ->where('non_ib_item_id', $perIbItems['Plastik sheet']->id)->sole()->quantity);
            $this->assertSame('8.000', NonIbStockBalance::query()->where('owner_key', 'user:'.$operator->id)
                ->where('non_ib_item_id', $perIbItems['Glove']->id)->sole()->quantity);
            $this->assertDatabaseHas('non_ib_stock_movements', [
                'non_ib_item_id' => $perIbItems['Glove']->id,
                'pregnancy_record_id' => $record->id,
                'movement_type' => 'usage',
                'quantity' => 2,
            ]);
        }

        $rezaIb->update(['status' => 'Gagal/Keguguran']);
        Cow::query()->findOrFail($rezaIb->cow_id)->update(['current_status' => 'Tidak Bunting']);
        $this->actingAs($reza)->post(route('pregnancy.store'), [
            'cow_id' => $rezaIb->cow_id,
            'insemination_date' => Carbon::today()->toDateString(),
            'straw_mode' => 'custom',
            'straw_rumpun' => 'Bali',
            'straw_kode_bull' => 'BALI-UJI',
            'straw_kode_batch' => 'BELUM-TERCATAT',
            'supply_usage' => [
                $perIbItems['Plastik sheet']->id => 0.5,
                $perIbItems['Glove']->id => 1.5,
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $rezaNextIb = PregnancyRecord::query()->where('cow_id', $rezaIb->cow_id)->where('ib_ke', 2)->sole();
        $this->assertSame('8.500', NonIbStockBalance::query()->where('owner_key', 'user:'.$reza->id)
            ->where('non_ib_item_id', $perIbItems['Plastik sheet']->id)->sole()->quantity);
        $this->assertSame('6.500', NonIbStockBalance::query()->where('owner_key', 'user:'.$reza->id)
            ->where('non_ib_item_id', $perIbItems['Glove']->id)->sole()->quantity);
        $this->assertDatabaseHas('non_ib_stock_movements', [
            'non_ib_item_id' => $perIbItems['Plastik sheet']->id,
            'pregnancy_record_id' => $rezaNextIb->id,
            'quantity' => 0.5,
        ]);

        $emptyOperator = User::factory()->create(['regency_id' => $north->id])->assignRole('inseminator');
        try {
            $inventory->consumeForInsemination($emptyOperator, 'Bali', null, $emptyOperator);
            $this->fail('An inseminator without available personal stock must not record IB usage.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('straw_stock_balances', ['owner_key' => 'user:'.$emptyOperator->id]);
        }
    }

    public function test_non_ib_proposals_filter_by_date_and_track_stock_through_manual_use(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $region = Regency::create(['code' => 'UJI-NIB', 'name' => 'Kabupaten Non-IB']);
        $local = User::factory()->create(['regency_id' => $region->id])->assignRole('admin_kabupaten_kota');
        $operator = User::factory()->create(['regency_id' => $region->id])->assignRole('inseminator');
        $province = User::factory()->create()->assignRole('admin_provinsi');
        $kabid = User::factory()->create()->assignRole('kabid');
        $head = User::factory()->create()->assignRole('kepala_dinas');
        $nitrogen = NonIbItem::query()->where('name', 'N2')->sole();
        $inventory = app(NonIbInventory::class);
        $inventory->restock($nitrogen, 20, $province, 'Pengadaan awal');

        $this->actingAs($local)->post(route('straws.proposals.store'), [
            'items' => [[
                'type' => 'non_ib',
                'operator_id' => $operator->id,
                'supply_id' => $nitrogen->id,
                'quantity' => '15.5',
            ]],
        ])->assertRedirect(route('straws.proposals'))->assertSessionHasNoErrors();
        $proposal = StrawProposal::query()->where('regency_id', $region->id)->sole();
        StrawProposal::create([
            'regency_id' => $region->id,
            'letter' => 'OLD-REF',
            'letter_date' => today()->subDay()->toDateString(),
            'items' => [],
            'status' => 'diajukan',
            'history' => [],
        ]);

        $this->actingAs($local)->get(route('straws.proposals', [
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
        ]))->assertOk()->assertSee($proposal->letter)->assertDontSee('OLD-REF');

        $url = route('straws.proposals.process', $proposal);
        $this->actingAs($province)->post($url, ['action' => 'verify', 'allocated' => ['12.5']])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($kabid)->post($url, ['action' => 'initial'])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($head)->post($url, ['action' => 'approve'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('7.500', NonIbStockBalance::query()->where('owner_key', 'province')
            ->where('non_ib_item_id', $nitrogen->id)->sole()->quantity);
        $this->assertSame('12.500', NonIbStockBalance::query()->where('owner_key', 'regency:'.$region->id)
            ->where('non_ib_item_id', $nitrogen->id)->sole()->quantity);

        $this->actingAs($local)->post(route('straws.non-ib.transfer'), [
            'operator_id' => $operator->id,
            'non_ib_item_id' => $nitrogen->id,
            'quantity' => '2.5',
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($operator)->post(route('straws.non-ib.usage'), [
            'non_ib_item_id' => $nitrogen->id,
            'quantity' => '1.25',
            'notes' => 'Pengisian berkala dua mingguan',
        ])->assertRedirect()->assertSessionHasNoErrors();

        $this->assertSame('1.250', NonIbStockBalance::query()->where('owner_key', 'user:'.$operator->id)
            ->where('non_ib_item_id', $nitrogen->id)->sole()->quantity);
        $this->assertSame('10.000', NonIbStockBalance::query()->where('owner_key', 'regency:'.$region->id)
            ->where('non_ib_item_id', $nitrogen->id)->sole()->quantity);
        $this->assertDatabaseHas('non_ib_stock_movements', [
            'non_ib_item_id' => $nitrogen->id,
            'movement_type' => 'usage',
            'notes' => 'Pengisian berkala dua mingguan',
        ]);
        $this->actingAs($operator)->get(route('straws.non-ib.index'))->assertOk()
            ->assertSee('Catat pemakaian berkala')->assertSee('N2');
    }

    public function test_proposal_matrix_saves_multiple_breeds_and_supplies_for_each_operator(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $region = Regency::create(['code' => 'UJI-MATRIX', 'name' => 'Kabupaten Matriks']);
        $local = User::factory()->create(['regency_id' => $region->id])->assignRole('admin_kabupaten_kota');
        $operator = User::factory()->create(['regency_id' => $region->id])->assignRole('inseminator');
        $inventory = app(StrawInventory::class);

        foreach (['Bali', 'Simental'] as $breed) {
            $inventory->importMovement([
                'movement_type' => 'opening',
                'source_reference' => 'test:proposal-matrix:'.$breed,
                'from' => null,
                'to' => StrawInventory::provinceOwner(),
                'breed' => $breed,
                'quantity' => 100,
            ]);
        }

        $breeds = BullStraw::distinct()->pluck('breed')
            ->merge(StrawStockBalance::where('owner_key', 'province')->distinct()->pluck('breed'))
            ->map(fn ($breed) => StrawInventory::canonicalBreed($breed))->unique()->sort()->values();
        $plastic = NonIbItem::query()->where('name', 'Plastik sheet')->sole();
        $glove = NonIbItem::query()->where('name', 'Glove')->sole();

        $this->actingAs($local)->get(route('straws.proposals'))->assertOk()
            ->assertSee('Nama inseminator')->assertSee('Bali')
            ->assertSee('Plastik sheet')->assertSee('Glove')
            ->assertSee('Tambah inseminator / baris baru')
            ->assertSee('Simpan Semua')->assertSee('Batal')->assertSee('Tambah dosis Bali');
        $this->post(route('straws.proposals.store'), [
            'operator_rows' => [[
                'operator_id' => $operator->id,
                'breeds' => [
                    $breeds->search('Bali') => 25,
                    $breeds->search('Simental') => 10,
                ],
                'supplies' => [
                    $plastic->id => 2,
                    $glove->id => 1,
                ],
            ]],
        ])->assertRedirect(route('straws.proposals'))->assertSessionHasNoErrors();

        $proposal = StrawProposal::query()->where('regency_id', $region->id)->sole();
        $this->assertEqualsCanonicalizing([
            ['ib', 'Bali', 25.0],
            ['ib', 'Simental', 10.0],
            ['non_ib', 'Plastik sheet', 2.0],
            ['non_ib', 'Glove', 1.0],
        ], collect($proposal->items)->map(fn ($item) => [
            $item['type'],
            $item['type'] === 'ib' ? $item['breed'] : $item['item'],
            (float) $item['quantity'],
        ])->all());
    }

    public function test_province_proposal_cards_filter_the_list_by_regency(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $north = Regency::create(['code' => 'UJI-CARD-UT', 'name' => 'Kabupaten Utara']);
        $city = Regency::create(['code' => 'UJI-CARD-KG', 'name' => 'Kota Gorontalo']);
        $province = User::factory()->create()->assignRole('admin_provinsi');

        foreach ([[$north, 'REQ-UTARA'], [$city, 'REQ-KOTA']] as [$region, $reference]) {
            StrawProposal::create([
                'regency_id' => $region->id,
                'letter' => $reference,
                'letter_date' => today()->toDateString(),
                'items' => [],
                'status' => 'diajukan',
                'history' => [],
            ]);
        }

        $this->actingAs($province)->get(route('straws.proposals'))->assertOk()
            ->assertSee('Pengajuan per kabupaten/kota')
            ->assertSee('Kabupaten Utara')->assertSee('Kota Gorontalo')
            ->assertSee('REQ-UTARA')->assertSee('REQ-KOTA');
        $this->get(route('straws.proposals', ['regency_id' => $north->id]))
            ->assertOk()->assertSee('REQ-UTARA')->assertDontSee('REQ-KOTA');
    }

    public function test_applicant_can_cancel_only_own_unverified_proposals_and_preserves_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $region = Regency::create(['code' => 'UJI-CANCEL', 'name' => 'Kabupaten Pembatal']);
        $otherRegion = Regency::create(['code' => 'UJI-CANCEL-OTHER', 'name' => 'Kabupaten Lain']);
        $local = User::factory()->create(['regency_id' => $region->id])->assignRole('admin_kabupaten_kota');
        $otherLocal = User::factory()->create(['regency_id' => $otherRegion->id])->assignRole('admin_kabupaten_kota');
        $province = User::factory()->create()->assignRole('admin_provinsi');
        $history = [[
            'actor_id' => $local->id,
            'actor' => $local->name,
            'label' => 'Diajukan',
            'note' => null,
            'time' => now()->toIso8601String(),
        ]];
        $pending = StrawProposal::create([
            'regency_id' => $region->id,
            'letter' => 'REQ-CANCEL-PENDING',
            'letter_date' => today()->toDateString(),
            'items' => [],
            'status' => 'diajukan',
            'history' => $history,
        ]);
        $processed = StrawProposal::create([
            'regency_id' => $region->id,
            'letter' => 'REQ-CANCEL-PROCESSED',
            'letter_date' => today()->toDateString(),
            'items' => [],
            'status' => 'menunggu_kabid',
            'history' => $history,
        ]);
        $otherPending = StrawProposal::create([
            'regency_id' => $otherRegion->id,
            'letter' => 'REQ-CANCEL-OTHER',
            'letter_date' => today()->toDateString(),
            'items' => [],
            'status' => 'diajukan',
            'history' => [],
        ]);

        $cancelUrl = route('straws.proposals.cancel', $pending);
        $this->actingAs($local)->get(route('straws.proposals'))->assertOk()->assertSee('Batalkan usulan');
        $this->post($cancelUrl)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('dibatalkan', $pending->fresh()->status);
        $this->assertSame('Dibatalkan oleh pemohon', $pending->fresh()->history[1]['label']);

        $this->post(route('straws.proposals.cancel', $processed))->assertStatus(409);
        $this->post(route('straws.proposals.cancel', $otherPending))->assertForbidden();
        $this->actingAs($otherLocal)->post(route('straws.proposals.cancel', $otherPending))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($province)->post(route('straws.proposals.cancel', $pending))->assertForbidden();
    }

    public function test_proposal_numbers_follow_the_wita_month_across_districts(): void
    {
        $this->seed(RolePermissionSeeder::class);
        foreach ([
            ['2026-12-01 00:01', 'IB-20261201-001'],
            ['2026-12-31 23:59', 'IB-20261231-002'],
            ['2027-01-01 00:00', 'IB-20270101-001'],
        ] as $index => [$date, $number]) {
            $this->travelTo(Carbon::parse($date, 'Asia/Makassar'));
            $region = Regency::create(['code' => 'T'.$index, 'name' => 'Wilayah '.$index]);
            $admin = User::factory()->create(['regency_id' => $region->id])->assignRole('admin_kabupaten_kota');
            $operator = User::factory()->create(['regency_id' => $region->id])->assignRole('inseminator');
            $this->actingAs($admin)->post(route('straws.proposals.store'), [
                'letter' => 'manual', 'letter_date' => '2020-01-01',
                'items' => [['operator_id' => $operator->id, 'breed' => 'Bali', 'quantity' => 50]],
            ])->assertRedirect(route('straws.proposals'))->assertSessionHasNoErrors();
            $this->assertDatabaseHas('straw_proposals', [
                'regency_id' => $region->id, 'letter' => $number, 'letter_date' => substr($date, 0, 10),
            ]);
            $this->get(route('straws.proposals'))->assertOk()->assertSee('ID pengajuan '.$number)
                ->assertDontSee('name="letter"', false)->assertDontSee('name="letter_date"', false);
        }
    }

    public function test_partial_allocation_must_be_reverified_if_stock_changes_before_approval(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $region = Regency::create(['code' => 'TEST', 'name' => 'Kabupaten uji']);
        $local = User::factory()->create(['regency_id' => $region->id])->assignRole('admin_kabupaten_kota');
        $operator = User::factory()->create(['regency_id' => $region->id])->assignRole('inseminator');
        $province = User::factory()->create()->assignRole('admin_provinsi');
        $kabid = User::factory()->create()->assignRole('kabid');
        $head = User::factory()->create()->assignRole('kepala_dinas');
        app(StrawInventory::class)->importMovement([
            'movement_type' => 'opening', 'source_reference' => 'test:30', 'from' => null,
            'to' => StrawInventory::provinceOwner(), 'breed' => 'Bali', 'quantity' => 30,
        ]);
        $this->actingAs($local)->post(route('straws.proposals.store'), [
            'items' => [['operator_id' => $operator->id, 'breed' => 'Bali', 'quantity' => 50]],
        ])->assertSessionHasNoErrors();
        $proposal = StrawProposal::sole();
        $url = route('straws.proposals.process', $proposal);
        $this->actingAs($province)->post($url, ['action' => 'verify', 'allocated' => [50]])->assertSessionHasErrors('allocated');
        $this->post($url, ['action' => 'verify', 'allocated' => [30]])->assertSessionHasNoErrors();
        $this->post($url, ['action' => 'initial'])->assertForbidden();
        $this->actingAs($kabid)->post($url, ['action' => 'initial'])->assertSessionHasNoErrors();
        $balance = StrawStockBalance::where('owner_key', 'province')->sole();
        $balance->update(['quantity' => 29]);
        $this->actingAs($head)->post($url, ['action' => 'approve'])->assertSessionHasErrors('stock');
        $this->assertDatabaseMissing('straw_stock_movements', ['movement_type' => 'transfer']);
        $this->post($url, ['action' => 'return', 'note' => 'Periksa saldo terbaru'])->assertSessionHasNoErrors();
        $this->assertSame('diajukan', $proposal->fresh()->status);
        $this->assertEquals(50, $proposal->fresh()->items[0]['quantity']);
    }

    public function test_official_signs_in_through_the_provincial_portal_and_reaches_proposals(): void
    {
        $official = User::factory()->create(['password' => bcrypt('contoh-pengujian-123')])->assignRole('kabid');
        $this->post('/login', ['login_role' => 'admin_provinsi', 'email' => $official->email, 'password' => 'contoh-pengujian-123'])
            ->assertRedirect(route('dashboard'));
        $this->get(route('dashboard'))->assertRedirect(route('straws.proposals'));
        $this->get(route('straws.proposals'))->assertOk()->assertSee('Usulan distribusi straw');
    }

    public function test_unmapped_historical_usage_is_recorded_without_changing_stock_balances(): void
    {
        $this->seed(DatabaseSeeder::class);

        $unmapped = StrawStockMovement::query()->where('movement_type', 'historical_usage_unmapped');

        $this->assertGreaterThan(0, $unmapped->sum('quantity'));
        $this->assertSame(6639, (int) $unmapped->sum('quantity'));
        $this->assertSame(0, (clone $unmapped)->whereNotNull('from_owner_key')->count());
        $this->assertSame(0, (clone $unmapped)->whereNotNull('to_owner_key')->count());
        $this->assertSame(0, (clone $unmapped)->whereNull('from_regency_id')->count());
        $this->assertSame(
            (int) $unmapped->sum('quantity'),
            (int) $unmapped->where('notes', 'like', '%saldo akun tidak diubah%')->sum('quantity')
        );

        $warehouse = fn () => (int) StrawStockBalance::where('owner_key', 'province')->sum('quantity')
            + (int) BullStraw::sum('stock');
        $this->assertSame(40754 - 21140, $warehouse());
        $movementCount = StrawStockMovement::query()->count();
        $balanceTotal = StrawStockBalance::query()->sum('quantity');
        $this->seed(StrawInventorySeeder::class);

        $this->assertSame($movementCount, StrawStockMovement::query()->count());
        $this->assertSame($balanceTotal, StrawStockBalance::query()->sum('quantity'));
        $this->assertSame(19614, $warehouse());
    }
}
