<?php

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        app(RolePermissionSeeder::class)->run();

        $legacyRoles = Role::query()->where('guard_name', 'web')->whereIn('name', ['admin', 'operator'])->get();
        foreach ($legacyRoles as $legacyRole) {
            User::role($legacyRole)->with('roles')->chunkById(500, function ($users) use ($legacyRole): void {
                DB::transaction(function () use ($users, $legacyRole): void {
                    foreach ($users as $user) {
                        if (!$user->hasAnyRole(['admin_provinsi', 'admin_kabupaten_kota', 'inseminator'])) {
                            $role = match ($legacyRole->name) {
                                'admin' => $user->regency_id === null ? 'admin_provinsi' : 'admin_kabupaten_kota',
                                'operator' => 'inseminator',
                            };
                            $user->assignRole($role);
                        }

                        $user->removeRole($legacyRole);
                    }
                });
            });
        }
    }

    public function down(): void
    {
        // Preserve the current assignments during a rollback.
    }
};
