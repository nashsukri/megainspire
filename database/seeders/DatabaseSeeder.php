<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Reference data is safe for every environment and idempotent (re-runnable).
     * Demonstration content is only seeded when SEED_DEMO_DATA=true and never in production.
     */
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SuperAdminSeeder::class,
            SettingsSeeder::class,
            BusinessDivisionSeeder::class,
            PartnerCategorySeeder::class,
            CmsPageSeeder::class,
            HomepageSectionSeeder::class,
        ]);

        if (config('inspireone.seed_demo_data') && ! app()->isProduction()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
