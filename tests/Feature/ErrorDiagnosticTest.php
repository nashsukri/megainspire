<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** The 500 page shows the technical reason to a signed-in Super Admin only. */
class ErrorDiagnosticTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.debug' => false]);
        $this->seed(RolesAndPermissionsSeeder::class);
        Route::middleware('web')->get('/_test/boom', fn () => throw new RuntimeException('Simulated host failure: filter_var missing'));
    }

    public function test_visitors_see_only_the_friendly_message(): void
    {
        $this->get('/_test/boom')->assertStatus(500)
            ->assertSee('Something went wrong')
            ->assertDontSee('Simulated host failure')
            ->assertDontSee('Super Admin only');
    }

    public function test_other_staff_do_not_see_the_technical_reason(): void
    {
        $staff = User::factory()->create(['is_active' => true]);
        $staff->assignRole(RoleName::Administrator->value);

        $this->actingAs($staff)->get('/_test/boom')->assertStatus(500)->assertDontSee('Simulated host failure');
    }

    public function test_super_admin_sees_the_exception_message_and_location(): void
    {
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole(RoleName::SuperAdmin->value);

        $this->actingAs($admin)->get('/_test/boom')->assertStatus(500)
            ->assertSee('Super Admin only')
            ->assertSee('RuntimeException: Simulated host failure: filter_var missing')
            ->assertSee('tests/Feature/ErrorDiagnosticTest.php:');
    }
}
