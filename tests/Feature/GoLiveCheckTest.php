<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Events\Models\Event;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class GoLiveCheckTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_testing_environment_is_reported_as_not_ready(): void
    {
        $this->artisan('inspireone:check')
            ->expectsOutputToContain('APP_ENV is production')
            ->expectsOutputToContain('Not ready for go-live')
            ->assertFailed();
    }

    public function test_a_production_configuration_passes_with_only_content_warnings(): void
    {
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, CmsPageSeeder::class]);
        User::factory()->create(['email' => 'owner@megainspire.com.my', 'is_active' => true])
            ->assignRole(RoleName::SuperAdmin->value);

        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.url' => 'https://megainspire.com.my',
            'session.secure' => true,
            'mail.default' => 'smtp',
            'mail.from.address' => 'hello@megainspire.com.my',
            'queue.default' => 'database',
            'logging.default' => 'stack',
            'logging.channels.stack.channels' => ['daily'],
            'logging.channels.daily.level' => 'warning',
            'inspireone.seed_demo_data' => false,
        ]);

        // Storage link and built assets are deployment artefacts; only check them when present here.
        $missing = (int) ! file_exists(public_path('storage')) + (int) ! file_exists(public_path('build/manifest.json'));

        $command = $this->artisan('inspireone:check');

        // Seeded legal pages still carry the draft notice and BCL links are empty: warnings, not blockers.
        $missing === 0
            ? $command->expectsOutputToContain('No blocking items')->assertSuccessful()
            : $command->expectsOutputToContain("{$missing} blocking item(s)")->assertFailed();
    }

    public function test_demo_records_block_go_live(): void
    {
        $this->seed([SettingsSeeder::class]);
        Event::factory()->create(['title' => 'Demo: Sample Event']);

        $this->artisan('inspireone:check')
            ->expectsOutputToContain('1 event/portfolio/media record(s) titled "Demo:"')
            ->assertFailed();
    }

    public function test_log_level_is_read_from_the_channels_inside_a_stack(): void
    {
        config(['logging.default' => 'stack', 'logging.channels.stack.channels' => ['daily'], 'logging.channels.daily.level' => 'warning']);
        Artisan::call('inspireone:check');
        $this->assertMatchesRegularExpression('/OK\s*\|\s*LOG_LEVEL is not debug/', Artisan::output());

        config(['logging.channels.stack.channels' => ['daily', 'single'], 'logging.channels.single.level' => 'debug']);
        Artisan::call('inspireone:check');
        $this->assertMatchesRegularExpression('/WARN\s*\|\s*LOG_LEVEL is not debug/', Artisan::output());
    }
}
