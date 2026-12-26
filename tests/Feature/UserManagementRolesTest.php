<?php

namespace Tests\Feature;

use App\Models\Regency;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementRolesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_receive_multiple_roles_with_one_regency_scope(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@siternak.go.id')->firstOrFail();
        $regency = Regency::where('name', 'Kabupaten Gorontalo')->firstOrFail();

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Admin Inseminator',
            'email' => 'admin.inseminator@siternak.go.id',
            'roles' => ['admin_kabupaten_kota', 'inseminator'],
            'regency_id' => $regency->id,
            'password' => 'secure12345',
        ])->assertSessionHasNoErrors();

        $user = User::where('email', 'admin.inseminator@siternak.go.id')->firstOrFail();
        $this->assertTrue($user->hasAllRoles(['admin_kabupaten_kota', 'inseminator']));
        $this->assertSame($regency->id, $user->regency_id);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('data-user-role-picker', false)
            ->assertSee('roles[]', false);
    }

    public function test_incompatible_roles_and_admin_without_required_regency_are_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@siternak.go.id')->firstOrFail();
        $this->actingAs($admin);

        $base = [
            'name' => 'Akun Role Uji',
            'email' => 'role.uji@siternak.go.id',
            'password' => 'secure12345',
        ];

        $this->post(route('users.store'), $base + [
            'roles' => ['guest', 'inseminator'],
        ])->assertSessionHasErrors('roles');

        $this->post(route('users.store'), $base + [
            'roles' => ['admin_kabupaten_kota'],
        ])->assertSessionHasErrors('regency_id');

        $this->assertDatabaseMissing('users', ['email' => 'role.uji@siternak.go.id']);
    }
}
