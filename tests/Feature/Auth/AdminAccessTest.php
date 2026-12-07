<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Models\Partner;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_guests_are_redirected_to_the_inspireone_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('InspireONE');
    }

    public function test_every_staff_role_can_open_the_dashboard(): void
    {
        foreach (RoleName::staff() as $role) {
            $user = User::factory()->withRole($role)->create();
            $this->actingAs($user)->get('/admin')->assertOk();
        }
    }

    public function test_customer_and_partner_roles_cannot_access_the_admin_panel(): void
    {
        foreach ([RoleName::Customer, RoleName::Partner] as $role) {
            $user = User::factory()->withRole($role->value)->create();
            $this->actingAs($user)->get('/admin')->assertForbidden();
        }
    }

    public function test_users_without_a_role_and_inactive_staff_are_denied(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();

        $inactive = User::factory()->inactive()->withRole(RoleName::Administrator->value)->create();
        $this->actingAs($inactive)->get('/admin')->assertForbidden();
    }

    public function test_super_admin_passes_every_gate(): void
    {
        $admin = User::factory()->withRole(RoleName::SuperAdmin->value)->create();

        $this->assertTrue($admin->can('roles.manage'));
        $this->assertTrue($admin->can('update', Inquiry::factory()->create()));
    }

    public function test_only_super_admin_manages_roles(): void
    {
        $administrator = User::factory()->withRole(RoleName::Administrator->value)->create();

        $this->assertFalse($administrator->can('roles.manage'));
        $this->assertTrue($administrator->can('users.manage'));
    }

    public function test_consultants_only_see_inquiries_assigned_to_them(): void
    {
        $consultant = User::factory()->withRole(RoleName::EventConsultant->value)->create();
        $mine = Inquiry::factory()->create(['assigned_to' => $consultant->id]);
        $other = Inquiry::factory()->create();

        $this->assertTrue($consultant->can('view', $mine));
        $this->assertTrue($consultant->can('update', $mine));
        $this->assertFalse($consultant->can('view', $other));
        $this->assertFalse($consultant->can('update', $other));
        $this->assertSame([$mine->id], Inquiry::visibleTo($consultant)->pluck('id')->all());
    }

    public function test_sales_officers_see_all_inquiries_but_finance_cannot_edit_them(): void
    {
        $sales = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();
        $finance = User::factory()->withRole(RoleName::FinanceOfficer->value)->create();
        $inquiry = Inquiry::factory()->create();

        $this->assertTrue($sales->can('update', $inquiry));
        $this->assertTrue($finance->can('view', $inquiry));
        $this->assertFalse($finance->can('update', $inquiry));
        $this->assertFalse($sales->can('delete', $inquiry));
    }

    public function test_partner_review_and_document_permissions(): void
    {
        $partner = Partner::factory()->create();
        $management = User::factory()->withRole(RoleName::Management->value)->create();
        $consultant = User::factory()->withRole(RoleName::EventConsultant->value)->create();

        $this->assertTrue($management->can('review', $partner));
        $this->assertTrue($management->can('downloadDocuments', $partner));
        $this->assertFalse($consultant->can('review', $partner));
        $this->assertFalse($consultant->can('downloadDocuments', $partner));
    }

    public function test_inquiries_and_partners_cannot_be_created_from_admin(): void
    {
        $admin = User::factory()->withRole(RoleName::SuperAdmin->value)->create();

        // Super Admin bypasses gates, so verify the policies themselves for regular admins.
        $administrator = User::factory()->withRole(RoleName::Administrator->value)->create();
        $this->assertFalse($administrator->can('create', Inquiry::class));
        $this->assertFalse($administrator->can('create', Partner::class));
        $this->assertNotNull($admin);
    }

    public function test_successful_login_updates_last_login_and_is_audited(): void
    {
        $user = User::factory()->withRole(RoleName::Administrator->value)->create();

        event(new Login('web', $user, false));

        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login', 'auditable_id' => $user->id]);
    }
}
