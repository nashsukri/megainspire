<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Events\Models\Event;
use App\Modules\Identity\Support\PermissionCatalogue;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Models\Partner;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\PartnerCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Every parameterless InspireONE screen, for every staff role: allowed (200) or refused (403), never an error. */
class AdminAccessSweepTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class, SettingsSeeder::class, BusinessDivisionSeeder::class,
            CmsPageSeeder::class, HomepageSectionSeeder::class, PartnerCategorySeeder::class,
        ]);
        Inquiry::factory()->count(2)->create();
        Partner::factory()->create();
        Event::factory()->create();
    }

    /** @return list<string> */
    private function adminUrls(): array
    {
        return collect(Route::getRoutes()->getRoutes())
            ->filter(fn (RoutingRoute $r) => str_starts_with((string) $r->getName(), 'filament.admin.')
                && in_array('GET', $r->methods(), true)
                && ! str_contains($r->uri(), '{')
                && ! preg_match('/auth|login|logout|password|email-verification|tenant/', (string) $r->getName()))
            ->map(fn (RoutingRoute $r) => '/'.$r->uri())
            ->unique()->values()->all();
    }

    /** @return array<string, array{RoleName}> */
    public static function staffRoles(): array
    {
        return collect(RoleName::cases())
            ->filter(fn (RoleName $r) => in_array($r->value, RoleName::staff(), true))
            ->mapWithKeys(fn (RoleName $r) => [$r->value => [$r]])->all();
    }

    #[DataProvider('staffRoles')]
    public function test_every_screen_is_allowed_or_refused_cleanly(RoleName $role): void
    {
        $this->actingAs(User::factory()->withRole($role->value)->create());
        $urls = $this->adminUrls();
        $this->assertGreaterThan(30, count($urls));

        $allowed = 0;
        foreach ($urls as $url) {
            $status = $this->get($url)->status();
            $this->assertContains($status, [200, 403], "$role->value got $status on $url");
            $allowed += $status === 200 ? 1 : 0;
        }

        $this->assertGreaterThan(0, $allowed);
    }

    public function test_super_admin_can_open_every_screen(): void
    {
        $this->actingAs(User::factory()->withRole(RoleName::SuperAdmin->value)->create());

        foreach ($this->adminUrls() as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_portal_roles_and_inactive_staff_cannot_enter(): void
    {
        foreach ([RoleName::Customer, RoleName::Partner] as $role) {
            $this->actingAs(User::factory()->withRole($role->value)->create());
            $this->get('/admin')->assertForbidden();
        }

        $this->actingAs(User::factory()->inactive()->withRole(RoleName::Administrator->value)->create());
        $this->get('/admin')->assertForbidden();
    }

    public function test_administrator_lacks_only_role_management_and_the_owners_expense_tracker(): void
    {
        $this->assertEqualsCanonicalizing(['roles.manage', ...PermissionCatalogue::OWNER_ONLY], array_values(array_diff(
            array_keys(PermissionCatalogue::permissions()),
            PermissionCatalogue::matrix()[RoleName::Administrator->value],
        )));
    }
}
