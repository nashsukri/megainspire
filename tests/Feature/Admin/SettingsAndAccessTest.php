<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\BclSettings;
use App\Filament\Pages\Settings\ContactSettings;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SettingsAndAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, CmsPageSeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function actingAsRole(RoleName $role): User
    {
        $user = User::factory()->withRole($role->value)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_settings_screens_render_for_an_administrator(): void
    {
        $admin = $this->actingAsRole(RoleName::Administrator);
        AuditLog::record('test_event', $admin);

        foreach ([
            '/admin/settings/company-profile', '/admin/settings/contact', '/admin/settings/social-media', '/admin/settings/branding',
            '/admin/settings/email', '/admin/settings/bcl', '/admin/users', '/admin/users/create', '/admin/users/'.$admin->id.'/edit',
            '/admin/audit-logs', '/admin/audit-logs/'.AuditLog::value('id'),
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin')->assertSee(['Privacy Policy', 'Terms &amp; Conditions'], false);
        $this->get('/admin/roles')->assertForbidden();
    }

    public function test_settings_are_saved_and_bcl_urls_validated(): void
    {
        $this->actingAsRole(RoleName::Administrator);

        Livewire::test(ContactSettings::class)
            ->fillForm(['contact.email' => 'hello@megainspire.com.my'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('hello@megainspire.com.my', app(SettingsRepository::class)->get('contact.email'));

        Livewire::test(BclSettings::class)
            ->fillForm(['bcl.participant_access_url' => 'https://evil.example.com/login'])
            ->call('save')
            ->assertHasFormErrors(['bcl.participant_access_url']);

        Livewire::test(BclSettings::class)
            ->fillForm(['bcl.participant_access_url' => 'https://main.bcl.my/participant'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->get('/')->assertInertia(fn (Assert $page) => $page->where('bcl.participant_access', 'https://main.bcl.my/participant'));
    }

    public function test_roles_without_settings_access_are_refused(): void
    {
        $this->actingAsRole(RoleName::SalesCrmOfficer);

        foreach (['/admin/settings/company-profile', '/admin/settings/bcl', '/admin/users', '/admin/roles', '/admin/audit-logs'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->get('/admin')->assertDontSee('Privacy Policy');
    }

    public function test_administrator_creates_staff_but_cannot_grant_super_admin(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $data = ['name' => 'New Staff', 'email' => 'New.Staff@Example.com', 'locale' => 'en', 'is_active' => true,
            'password' => 'Str0ngPassword!', 'password_confirmation' => 'Str0ngPassword!'];

        Livewire::test(CreateUser::class)
            ->fillForm($data + ['role' => RoleName::SuperAdmin->value])
            ->call('create')
            ->assertHasFormErrors(['role']);

        Livewire::test(CreateUser::class)
            ->fillForm(['password' => 'short', 'password_confirmation' => 'short'] + $data + ['role' => RoleName::EventConsultant->value])
            ->call('create')
            ->assertHasFormErrors(['password']);

        Livewire::test(CreateUser::class)
            ->fillForm($data + ['role' => RoleName::EventConsultant->value])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'new.staff@example.com')->sole();
        $this->assertTrue($user->hasRole(RoleName::EventConsultant->value));
        $this->assertTrue(Hash::check('Str0ngPassword!', $user->password));

        $superAdmin = User::factory()->withRole(RoleName::SuperAdmin->value)->create();
        $this->get('/admin/users/'.$superAdmin->id.'/edit')->assertForbidden();
    }

    public function test_users_cannot_deactivate_or_demote_themselves(): void
    {
        $admin = $this->actingAsRole(RoleName::Administrator);

        Livewire::test(EditUser::class, ['record' => $admin->id])
            ->assertFormFieldIsDisabled('role')
            ->assertFormFieldIsDisabled('is_active')
            ->set('data.is_active', false)
            ->set('data.role', RoleName::FinanceOfficer->value)
            ->call('save');

        $admin->refresh();
        $this->assertTrue($admin->is_active);
        $this->assertTrue($admin->hasRole(RoleName::Administrator->value));
        Livewire::test(EditUser::class, ['record' => $admin->id])->assertActionHidden('delete');
    }

    public function test_super_admin_edits_role_permissions_with_an_audit_entry(): void
    {
        $this->actingAsRole(RoleName::SuperAdmin);
        $role = Role::findByName(RoleName::FinanceOfficer->value);

        $this->get('/admin/roles')->assertOk();
        $this->get('/admin/roles/'.Role::findByName(RoleName::SuperAdmin->value)->id.'/edit')->assertForbidden();

        $ids = $role->permissions->pluck('id')->push(Permission::findByName('events.manage')->id)->map(fn ($id) => (string) $id)->all();
        Livewire::test(EditRole::class, ['record' => $role->id])
            ->fillForm(['permissions' => $ids])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($role->fresh()->hasPermissionTo('events.manage'));
        $this->assertTrue(AuditLog::where('event', 'role_permissions_updated')->exists());
        $this->assertTrue(User::factory()->withRole(RoleName::FinanceOfficer->value)->create()->can('events.manage'));
    }
}
