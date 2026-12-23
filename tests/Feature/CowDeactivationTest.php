<?php

namespace Tests\Feature;

use App\Models\Cow;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CowDeactivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivation_requires_a_reason_and_other_requires_details(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cow = Cow::whereNotIn('current_status', Cow::EXIT_STATUSES)->firstOrFail();
        $admin = User::role('admin_provinsi')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('cows.deactivate', $cow->id))
            ->assertSessionHasErrors('exit_reason');

        $this->actingAs($admin)
            ->post(route('cows.deactivate', $cow->id), ['exit_reason' => 'Lainnya'])
            ->assertSessionHasErrors('exit_reason_details');

        $this->assertFalse($cow->fresh()->isExited());
    }

    public function test_deactivation_saves_reason_and_marks_cow_exited(): void
    {
        $this->seed(DatabaseSeeder::class);
        $cow = Cow::whereNotIn('current_status', Cow::EXIT_STATUSES)->firstOrFail();
        $admin = User::role('admin_provinsi')->firstOrFail();

        $this->actingAs($admin)
            ->post(route('cows.deactivate', $cow->id), [
                'exit_reason' => 'Lainnya',
                'exit_reason_details' => 'Dipindahkan ke peternakan lain',
            ])
            ->assertRedirect(route('cows.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('cows', [
            'id' => $cow->id,
            'current_status' => 'Lainnya',
            'exit_reason_details' => 'Dipindahkan ke peternakan lain',
        ]);
        $this->assertNotNull($cow->fresh()->exit_date);
        $this->assertTrue($cow->fresh()->isExited());
    }

    public function test_cow_list_shows_exited_cows_after_active_cows(): void
    {
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        $cows = Cow::whereNotIn('current_status', Cow::EXIT_STATUSES)->take(2)->get();
        $this->assertCount(2, $cows);

        $cows[0]->update(['name' => 'ORDER_ACTIVE_COW']);
        $inactiveCow = $cows[1];
        $inactiveCow->update([
            'name' => 'ORDER_INACTIVE_COW',
            'current_status' => 'Dijual',
        ]);

        $admin = User::role('admin_provinsi')->firstOrFail();
        $response = $this->actingAs($admin)->get(route('cows.index', ['search' => 'ORDER_']));
        $response->assertOk()
            ->assertSee('is-exited-row')
            ->assertSee('Inseminator Terakhir')
            ->assertSee(route('cows.show', ['id' => $cows[0]->id, 'search' => 'ORDER_']), false);

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'ORDER_INACTIVE_COW'),
            strpos($content, 'ORDER_ACTIVE_COW'),
            'Sapi aktif harus muncul sebelum sapi nonaktif.'
        );
    }
}
