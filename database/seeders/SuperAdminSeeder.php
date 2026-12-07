<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use Illuminate\Database\Seeder;

/** Creates the first Super Admin from INSPIREONE_ADMIN_* environment variables. No default password. */
class SuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('inspireone.admin.email');
        $password = config('inspireone.admin.password');

        if (! $email || ! $password) {
            $this->command?->warn('Super Admin not created: set INSPIREONE_ADMIN_EMAIL and INSPIREONE_ADMIN_PASSWORD, then re-run `php artisan db:seed --class=SuperAdminSeeder`.');

            return;
        }

        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => config('inspireone.admin.name', 'Super Admin'), 'password' => $password, 'is_active' => true, 'email_verified_at' => now()],
        );

        $user->assignRole(RoleName::SuperAdmin->value);
    }
}
