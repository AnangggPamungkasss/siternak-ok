<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\District;
use App\Models\PregnancyRecord;
use App\Models\Regency;
use App\Models\StrawProposal;
use App\Models\StrawStockBalance;
use App\Models\StrawStockMovement;
use App\Models\User;
use App\Models\Village;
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
            $this->actingAs($applicant)->get(route('straws.proposals'))->assertOk()->assertSee('Ajukan permintaan');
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

        $recordIb = function (User $operator, Regency $regency, string $prefix): PregnancyRecord {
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

        $emptyOperator = User::factory()->create(['regency_id' => $north->id])->assignRole('inseminator');
        try {
            $inventory->consumeForInsemination($emptyOperator, 'Bali', null, $emptyOperator);
            $this->fail('An inseminator without available personal stock must not record IB usage.');
        } catch (ValidationException) {
            $this->assertDatabaseMissing('straw_stock_balances', ['owner_key' => 'user:'.$emptyOperator->id]);
        }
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
