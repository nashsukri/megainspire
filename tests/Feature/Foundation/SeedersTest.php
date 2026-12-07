<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\HomepageSection;
use App\Modules\Events\Models\Event;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_data_is_seeded_and_idempotent(): void
    {
        $this->seed();
        $this->seed();

        $this->assertSame(4, BusinessDivision::count());
        $this->assertSame(['events', 'entertainment', 'education'], BusinessDivision::core()->ordered()->pluck('slug')->all());
        $this->assertSame(14, PartnerCategory::count());
        $this->assertSame(count(RoleName::cases()), Role::count());
        $this->assertSame(10, HomepageSection::count());
        $this->assertSame('Acara', BusinessDivision::where('slug', 'events')->first()->translate('name', 'ms'));
    }

    public function test_demo_data_is_not_seeded_by_default_and_no_admin_without_credentials(): void
    {
        $this->seed();

        $this->assertSame(0, Event::count());
        $this->assertSame(0, PortfolioProject::count());
        $this->assertSame(0, User::count());
    }

    public function test_super_admin_is_created_from_environment_configuration(): void
    {
        config(['inspireone.admin.email' => 'owner@example.test', 'inspireone.admin.password' => 'S3cure-pass!']);

        $this->seed();

        $admin = User::where('email', 'owner@example.test')->firstOrFail();
        $this->assertTrue($admin->hasRole(RoleName::SuperAdmin->value));
        $this->assertNotSame('S3cure-pass!', $admin->password);
    }
}
