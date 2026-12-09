<?php

namespace Tests\Feature;

use App\Models\Calf;
use App\Models\Farmer;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_farmer_lookup_restricts_contact_details_to_administrators(): void
    {
        $this->seed(DatabaseSeeder::class);
        $farmer = Farmer::whereNotNull('nik')->whereNotNull('phone')->firstOrFail();
        $url = route('farmers.search-json', ['q' => $farmer->name]);

        $this->getJson($url)->assertUnauthorized();
        $this->get(route('farmers.index', ['search' => $farmer->name]))
            ->assertOk()->assertDontSee($farmer->nik)->assertDontSee($farmer->phone);

        $guest = User::factory()->create()->assignRole('guest');
        $this->actingAs($guest)->getJson($url)->assertForbidden();

        $operator = User::role('operator')->firstOrFail();
        $this->flushSession();
        $this->actingAs($operator)->getJson($url)->assertOk()
            ->assertJsonMissingPath('0.nik')->assertJsonMissingPath('0.phone');

        $admin = User::role('admin')->whereNull('regency_id')->firstOrFail();
        $this->flushSession();
        $this->actingAs($admin)->getJson($url)->assertOk()
            ->assertJsonFragment(['id' => $farmer->id, 'nik' => $farmer->nik, 'phone' => $farmer->phone]);
    }

    public function test_staff_writes_respect_record_assignments_and_regency(): void
    {
        $this->seed(DatabaseSeeder::class);
        $calf = Calf::whereHas('pregnancyRecord', fn ($query) => $query->whereNotNull('operator_id'))
            ->with('pregnancyRecord', 'motherCow')->firstOrFail();
        $cow = $calf->motherCow;
        $owner = User::findOrFail($calf->pregnancyRecord->operator_id);
        $otherOperator = User::factory()->create()->assignRole('operator');
        $otherRegencyAdmin = User::role('admin')->whereNotNull('regency_id')
            ->where('regency_id', '!=', $cow->regency_id)->firstOrFail();

        $this->actingAs($otherOperator)->get(route('cows.edit', $cow))->assertForbidden();
        $this->get(route('cows.create', ['cow_id' => $cow->id]))->assertForbidden();
        $this->put(route('cows.update', $cow))->assertForbidden();
        $this->post(route('calves.promote', $calf))->assertForbidden();
        $this->put(route('calves.update', $calf))->assertForbidden();

        $this->flushSession();
        $this->actingAs($owner)->get(route('cows.edit', $cow))->assertOk();
        $this->get(route('calves.edit', $calf))->assertOk();
        $this->delete(route('cows.destroy', $cow))->assertForbidden();

        $this->flushSession();
        $this->actingAs($otherRegencyAdmin)->get(route('cows.edit', $cow))->assertForbidden();
        $this->delete(route('calves.destroy', $calf))->assertForbidden();
        $this->assertDatabaseHas('cows', ['id' => $cow->id]);
        $this->assertDatabaseHas('calves', ['id' => $calf->id]);
    }

    public function test_login_rejects_legacy_password_and_limits_repeated_attempts(): void
    {
        $user = User::factory()->create(['password' => 'password'])->assignRole('admin');
        $this->from('/login')->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'WrongPassword-2026'])
                ->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $user->email, 'password' => 'WrongPassword-2026'])
            ->assertTooManyRequests();
    }
}
