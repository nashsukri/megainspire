<?php

namespace Database\Seeders;

use App\Modules\Identity\Support\PermissionCatalogue;
use App\Modules\Identity\Support\RoleName;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (array_keys(PermissionCatalogue::permissions()) as $permission) {
            Permission::findOrCreate($permission, 'web');
        }

        foreach (PermissionCatalogue::matrix() as $roleName => $permissions) {
            Role::findOrCreate($roleName, 'web')->syncPermissions($permissions);
        }

        // Sanity: every role in the enum exists.
        foreach (RoleName::cases() as $role) {
            Role::findOrCreate($role->value, 'web');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
