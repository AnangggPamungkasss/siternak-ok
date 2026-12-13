<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\LocalSnapshot;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class LocalSnapshotTest extends TestCase
{
    use RefreshDatabase;

    public function test_transfer_keeps_links_but_not_sessions_and_refuses_an_existing_installation(): void
    {
        DB::beginTransaction();
        $this->seed(DatabaseSeeder::class);
        $user = User::role('admin_provinsi')->firstOrFail();
        DB::table('users')->where('id', $user->id)->update(['remember_token' => 'not-for-transfer']);
        $key = base64_encode(random_bytes(32));
        $snapshot = LocalSnapshot::capture();
        $encrypted = $snapshot->encrypt($key);
        $this->assertStringNotContainsString($user->email, $encrypted);
        $this->assertArrayNotHasKey('sessions', $snapshot->counts());
        $this->assertArrayNotHasKey('pregnancy_notification_deliveries', $snapshot->counts());
        DB::rollBack();

        $restored = LocalSnapshot::decrypt($encrypted, $key);
        $restored->install();
        foreach ($snapshot->counts() as $table => $count) {
            $this->assertDatabaseCount($table, $count);
        }
        $account = User::findOrFail($user->id);
        $this->assertTrue($account->isAdminProvinsi());
        $this->assertSame($user->password, $account->password);
        $this->assertNull($account->remember_token);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('sudah berisi data');
        $restored->install();
    }

    public function test_wrong_key_cannot_open_a_snapshot(): void
    {
        $payload = LocalSnapshot::capture()->encrypt(base64_encode(random_bytes(32)));
        $this->expectException(DecryptException::class);
        LocalSnapshot::decrypt($payload, base64_encode(random_bytes(32)));
    }
}
