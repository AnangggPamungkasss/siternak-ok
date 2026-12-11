<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'view-farmer-private-data',
            'manage-farmers',
            'manage-cows',
            'manage-calves',
            'manage-pregnancies',
            'manage-regions',
            'manage-straws',
            'manage-users',
            'view-reports',
        ];

        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        $allPermissions = Permission::query()->whereIn('name', $permissions)->get();
        $rolePermissions = [
            'admin_provinsi' => $permissions,
            'admin_kabupaten_kota' => [
                'view-farmer-private-data', 'manage-farmers', 'manage-cows',
                'manage-calves', 'manage-pregnancies', 'view-reports',
            ],
            'inseminator' => [
                'view-farmer-private-data', 'manage-cows', 'manage-calves',
                'manage-pregnancies', 'view-reports',
            ],
            'guest' => [],
        ];

        foreach ($rolePermissions as $name => $grantedPermissions) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($allPermissions->whereIn('name', $grantedPermissions));
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}