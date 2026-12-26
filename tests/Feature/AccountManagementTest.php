<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_open_personal_account_page(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('Kelola Akun')
            ->assertSee('Kosongkan jika tidak ingin mengganti kata sandi.')
            ->assertSee('Perbarui')
            ->assertSee('Batal')
            ->assertSee(route('account.edit'), false);
    }

    public function test_user_can_change_own_password_with_confirmation(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama'),
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->put(route('account.update'), [
                'password' => 'password-baru',
                'password_confirmation' => 'password-baru',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertTrue(Hash::check('password-baru', $user->fresh()->password));
    }

    public function test_empty_password_keeps_existing_password_unchanged(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('password-lama'),
            'is_active' => true,
        ]);
        $oldPasswordHash = $user->password;

        $this->actingAs($user)
            ->put(route('account.update'), [
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirect(route('account.edit'))
            ->assertSessionHas('success');

        $this->assertSame($oldPasswordHash, $user->fresh()->password);
    }

    public function test_new_password_must_have_at_least_eight_characters(): void
    {
        $user = User::factory()->create(['is_active' => true]);

        $this->actingAs($user)->put(route('account.update'), [
            'password' => 'abc1234',
            'password_confirmation' => 'abc1234',
        ])->assertSessionHasErrors('password');

        $this->put(route('account.update'), [
            'password' => 'abc12345',
            'password_confirmation' => 'abc12345',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('abc12345', $user->fresh()->password));
    }

    public function test_account_page_requires_authentication(): void
    {
        $this->get(route('account.edit'))->assertRedirect(route('login'));
        $this->put(route('account.update'), [])->assertRedirect(route('login'));
    }
}
