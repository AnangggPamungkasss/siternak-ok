<?php

namespace Tests\Feature;

use App\Models\Regency;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\InseminatorAccountsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InseminatorAccountsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_distribution_recipients_get_idempotent_inseminator_accounts_and_known_regions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where('email', 'guru@siternak.go.id')->firstOrFail();
        $this->assertSame('Pak Guru', $user->name);
        $this->assertSame('Kabupaten Bone Bolango', $user->regency->name);
        $this->assertTrue($user->hasRole('inseminator'));
        $this->assertTrue(Hash::check('guru123456', $user->password));

        $ambiguous = User::where('email', 'basrun@siternak.go.id')->firstOrFail();
        $this->assertNull($ambiguous->regency_id);
        $this->assertDatabaseHas('users', ['name' => 'Mohamad', 'email' => 'mohamad@siternak.go.id']);
        $this->assertDatabaseHas('users', ['name' => 'Mohamad Kamarudin', 'email' => 'mohamadkamarudin@siternak.go.id']);
        $this->assertDatabaseHas('users', ['name' => 'Pak Romi', 'email' => 'romi@siternak.go.id']);
        $this->assertDatabaseHas('users', ['name' => 'Romi Musa', 'email' => 'romimusa@siternak.go.id']);
        $this->assertSame(41, User::role('inseminator')->count());

        $userCount = User::count();
        $passwordHash = $user->password;
        $user->update(['email' => 'pak.guru@siternak.go.id']);
        $this->seed(InseminatorAccountsSeeder::class);
        $this->assertSame($userCount, User::count());
        $this->assertSame($user->id, User::where('email', 'guru@siternak.go.id')->value('id'));
        $this->assertSame($passwordHash, $user->fresh()->password);
    }

    public function test_user_management_accepts_eight_character_passwords_only(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::where('email', 'admin@siternak.go.id')->firstOrFail();
        $regency = Regency::where('name', 'Kabupaten Gorontalo')->firstOrFail();
        $payload = [
            'name' => 'Akun Uji Inseminator',
            'email' => 'akun.uji@siternak.go.id',
            'roles' => ['inseminator'],
            'regency_id' => $regency->id,
        ];

        $this->actingAs($admin)->post(route('users.store'), $payload + ['password' => 'abc1234'])
            ->assertSessionHasErrors('password');
        $this->post(route('users.store'), $payload + ['password' => 'abc12345'])
            ->assertSessionHasNoErrors();

        $created = User::where('email', 'akun.uji@siternak.go.id')->firstOrFail();
        $this->assertTrue(Hash::check('abc12345', $created->password));
        $this->assertTrue($created->hasRole('inseminator'));
    }
}
