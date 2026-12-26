<?php

namespace Tests\Feature;

use App\Models\BullStraw;
use App\Models\Calf;
use App\Models\Cow;
use App\Models\Farmer;
use App\Models\Regency;
use App\Models\StrawStockBalance;
use App\Models\StrawStockMovement;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FieldServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_lookup_only_returns_status_for_a_complete_cattle_number(): void
    {
        $cow = Cow::firstOrFail();
        $cow->update(['health_status' => 'Sakit']);
        $this->post(route('cows.public-status'), ['cow_nik' => $cow->cow_nik])
            ->assertOk()->assertSee($cow->current_status.' · Sakit')
            ->assertDontSee($cow->farmer->name)->assertDontSee($cow->cow_nik);
        $this->post(route('cows.public-status'), ['cow_nik' => '%'])
            ->assertSee('Sapi tidak ditemukan');
    }

    public function test_health_changes_preserve_reproductive_status_and_theft_ends_monitoring(): void
    {
        $this->actingAs(User::role('admin_provinsi')->firstOrFail());
        $cow = Cow::whereNotNull('village_id')->firstOrFail();
        $this->put(route('cows.update', $cow), $cow->only('name', 'breed', 'village_id', 'farmer_id') + [
            'health_status' => 'Sakit',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Sakit', $cow->fresh()->health_status);
        $this->assertSame($cow->current_status, $cow->fresh()->current_status);
        $this->post(route('cows.deactivate', $cow), ['exit_reason' => 'Dicuri'])->assertSessionHasNoErrors();
        $this->assertTrue($cow->fresh()->isExited());
        $calf = Calf::firstOrFail();
        $calf->update(['gender' => 'Betina', 'condition' => 'Mati']);
        $this->post(route('calves.promote', $calf))->assertSessionHas('error');
        $this->assertFalse((bool) $calf->fresh()->is_promoted);
    }

    public function test_dual_role_retains_regional_scope_and_profile_cannot_assign_privileges(): void
    {
        $admin = User::role('admin_provinsi')->firstOrFail();
        $regional = User::role('admin_kabupaten_kota')->firstOrFail();
        $this->actingAs($admin)->put(route('users.update', $regional),
            $regional->only('name', 'email', 'regency_id') + ['roles' => ['admin_kabupaten_kota', 'inseminator']]
        )->assertSessionHasNoErrors();
        $regional->refresh();
        $this->assertTrue($regional->isAdminKabupaten() && $regional->isOperator());
        $this->flushSession();
        $this->actingAs($regional)->put(route('account.update'), [
            'name' => 'Petugas rangkap', 'email' => 'rangkap@example.test',
            'role' => 'admin_provinsi', 'regency_id' => null,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Petugas rangkap', $regional->fresh()->name);
        $this->assertTrue($regional->fresh()->isAdminKabupaten());
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_farmer_search_filters_both_entry_points_by_regency(): void
    {
        $this->actingAs(User::role('admin_provinsi')->firstOrFail());
        $farmer = Farmer::whereNotNull('regency_id')->firstOrFail();
        $other = Regency::where('id', '!=', $farmer->regency_id)->firstOrFail();
        foreach (['farmers.search-json', 'farmers.search-ib'] as $route) {
            $this->getJson(route($route, ['q' => $farmer->name, 'regency_id' => $farmer->regency_id]))
                ->assertOk()->assertJsonFragment(['id' => $farmer->id, 'name' => $farmer->name]);
            $this->getJson(route($route, ['q' => $farmer->name, 'regency_id' => $other->id]))
                ->assertOk()->assertJsonMissing(['id' => $farmer->id, 'name' => $farmer->name]);
        }
    }

    public function test_damage_requires_private_evidence_and_does_not_double_deduct_stock(): void
    {
        Storage::fake('local');
        $admin = User::role('admin_provinsi')->firstOrFail();
        $operator = User::factory()->create()->assignRole('inseminator');
        $other = User::factory()->create()->assignRole('inseminator');
        $straw = BullStraw::firstOrFail();
        $straw->update(['stock' => 10, 'is_active' => true]);
        $balance = StrawStockBalance::create([
            'owner_key' => 'user:'.$operator->id, 'location_type' => 'inseminator',
            'user_id' => $operator->id, 'breed' => $straw->breed, 'quantity' => 10,
            'batch_key' => 'bull:'.$straw->id, 'bull_straw_id' => $straw->id,
        ]);
        $url = route('straws.damage', $balance);
        $this->actingAs($admin)->get(route('straws.index'))->assertDontSee($url);
        $this->post($url)->assertForbidden();
        $this->flushSession();
        $this->actingAs($other)->post($url)->assertForbidden();
        $this->flushSession();
        $this->actingAs($operator)->get(route('straws.distribution'))->assertSee($url);
        $data = ['original_stock' => 10, 'quantity' => 3, 'reason' => 'Kemasan pecah'];
        $this->post($url, $data)->assertSessionHasErrorsIn('damage', 'photo');
        $this->assertSame(10, $straw->fresh()->stock);
        $photo = fn () => new UploadedFile(public_path('icon-siternak.png'), 'bukti.png', 'image/png', null, true);
        $this->post($url, $data + ['photo' => $photo()])->assertSessionHasNoErrors();
        $this->assertSame(7, $balance->fresh()->quantity);
        $this->assertSame(10, $straw->fresh()->stock);
        $movement = StrawStockMovement::where('movement_type', 'damage')->sole();
        $this->assertDatabaseHas('straw_stock_movements', [
            'movement_type' => 'damage',
            'bull_straw_id' => $straw->id,
            'quantity' => 3,
            'from_owner_key' => 'user:'.$operator->id,
        ]);
        Storage::disk('local')->assertExists($movement->damage_photo);
        $proof = route('straws.damage-photo', $movement);
        $this->get($proof)->assertOk();
        $this->get(route('straws.distribution'))->assertSee($proof)->assertSee('Kemasan pecah');
        $this->post($url, $data + ['photo' => $photo()])->assertSessionHasErrorsIn('damage', 'quantity');
        $this->assertSame(7, $balance->fresh()->quantity);
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->flushSession();
        $this->actingAs($other)->get($proof)->assertNotFound();
        $this->flushSession();
        $this->actingAs($admin)->get($proof)->assertOk();
    }
}
