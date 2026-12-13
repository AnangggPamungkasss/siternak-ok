<?php

namespace Tests\Feature;

use App\Models\Cow;
use App\Models\PregnancyRecord;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Middleware;
use Tests\TestCase;

class WorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_pages_share_navigation_but_keep_administration_links_private(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $operator = User::role('inseminator')->firstOrFail();
        $this->actingAs($operator)->get('/cows')->assertOk()
            ->assertSee('data-workspace-filters', false)
            ->assertSee('id="st-navigation"', false)
            ->assertDontSee('Pengaturan halaman depan');
        $this->get('/cows-create')->assertOk()->assertSee('data-ib-steps', false);
        $this->get('/users')->assertForbidden();
        $this->flushSession();
        $this->actingAs(User::role('admin_provinsi')->firstOrFail())
            ->get(route('users.index', ['search' => $operator->email, 'role' => 'inseminator']))
            ->assertOk()
            ->assertViewHas('users', fn ($users) => $users->total() === 1 && $users->first()->is($operator));
        $this->get('/regions')->assertOk()->assertSee('data-region-search', false);
    }

    public function test_operator_dashboard_limits_history_and_uses_the_latest_service_for_repeat_ib(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $operator = User::role('inseminator')->firstOrFail();
        $record = PregnancyRecord::latest('id')->firstOrFail();
        $record->update(['operator_id' => $operator->id, 'status' => 'Gagal/Keguguran']);
        $record->cow->update(['current_status' => 'Tidak Bunting']);
        $this->actingAs($operator)->get('/dashboard')->assertOk()->assertSee('data-page', false);
        $this->get('/dashboard?classic=1')->assertOk()->assertViewIs('inseminator.dashboard');

        $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) (new Middleware)->version(request())]);
        $history = $this->get('/dashboard?tab=history')->assertOk()
            ->assertJsonPath('component', 'Dashboard')->assertJsonPath('props.admin', false)
            ->assertJsonMissingPath('props.regions')->json('props.items');
        $this->assertNotEmpty($history);
        $this->assertLessThanOrEqual(10, count($history));
        foreach ($history as $item) {
            $this->assertDatabaseHas('pregnancy_records', ['id' => $item['id'], 'operator_id' => $operator->id]);
        }
        $this->get('/dashboard?tab=ib&q='.urlencode($record->cow->cow_nik))
            ->assertOk()->assertJsonPath('props.items.0.cow', $record->cow_id);
        $record->update(['status' => 'Pasca IB']);
        $this->get('/dashboard?tab=ib&q='.urlencode($record->cow->cow_nik))
            ->assertOk()->assertJsonCount(0, 'props.items');
    }

    public function test_regional_admin_never_receives_another_regions_data(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $admin = User::role('admin_kabupaten_kota')->firstOrFail();
        $this->actingAs($admin)->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => (string) (new Middleware)->version(request())])
            ->get('/dashboard?tab=region&area=9999')->assertOk()
            ->assertJsonCount(1, 'props.regions')
            ->assertJsonPath('props.regions.0.id', $admin->regency_id)
            ->assertJsonMissingPath('props.links.Pengguna')
            ->assertJsonMissingPath('props.links.Wilayah')
            ->assertJsonPath('props.regions.0.ib', Cow::where('regency_id', $admin->regency_id)->has('pregnancyRecords')->count())
            ->assertJsonMissingPath('props.items');
    }
}
