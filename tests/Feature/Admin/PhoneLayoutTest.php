<?php

namespace Tests\Feature\Admin;

use App\Filament\Support\ContactButtons;
use App\Filament\Support\PhoneMenu;
use App\Models\User;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Expenses\Models\Commitment;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PhoneLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_bottom_bar_is_on_lists_and_details_but_leaves_forms_to_their_save_button(): void
    {
        $this->actingAs(User::factory()->withRole('super_admin')->create());
        $inquiry = Inquiry::factory()->create();

        foreach (['/admin', '/admin/expenses', '/admin/commitments', "/admin/inquiries/{$inquiry->id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('class="mi-bar"', false)->assertSee('id="mi-add-sheet"', false);
        }

        foreach (['/admin/expenses/create', '/admin/events/create'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('class="mi-bar"', false);
        }

        auth()->logout();
        $this->get('/admin/login')->assertOk()->assertDontSee('class="mi-bar"', false);
    }

    public function test_bar_and_shortcuts_offer_only_what_the_role_may_open(): void
    {
        $labels = fn (array $entries) => array_column($entries, 'label');

        $this->actingAs(User::factory()->withRole('super_admin')->create());
        $this->assertSame(['Inquiries', 'Expenses'], $labels(PhoneMenu::tabs()));
        $this->assertContains('Add expense', $labels(PhoneMenu::quickActions()));

        foreach (['administrator', 'sales_crm_officer', 'event_consultant', 'project_coordinator', 'finance_officer', 'management'] as $role) {
            $user = User::factory()->withRole($role)->create();
            $this->actingAs($user);
            $this->get('/admin')->assertOk()->assertDontSee('Add expense')->assertDontSee('Pay a bill')->assertDontSee('Bills overdue');

            foreach ([...PhoneMenu::tabs(), ...PhoneMenu::quickActions()] as $entry) {
                $this->get($entry['url'])->assertOk();
            }
        }
    }

    public function test_home_lists_waiting_work_and_keeps_other_peoples_bills_out(): void
    {
        $owner = User::factory()->withRole('super_admin')->create();
        $this->actingAs($owner);
        $this->get('/admin')->assertOk()->assertSee('up to date');

        Inquiry::factory()->count(2)->create();
        $other = User::factory()->withRole('super_admin')->create();
        Commitment::factory()->create(['user_id' => $other->id, 'company_id' => null, 'due_day' => 1, 'starts_on' => today()->startOfMonth()]);

        $waiting = collect(PhoneMenu::waiting())->pluck('count', 'label');
        $this->assertSame('2', $waiting['New inquiries']);
        $this->assertArrayNotHasKey('Bills overdue or due soon', $waiting->all());

        $this->actingAs($other);
        $this->assertSame('1', collect(PhoneMenu::waiting())->pluck('count', 'label')['Bills overdue or due soon']);
    }

    public function test_contact_buttons_understand_malaysian_and_foreign_numbers(): void
    {
        $this->assertSame('https://wa.me/60123456789', ContactButtons::whatsappUrl('012-345 6789'));
        $this->assertSame('https://wa.me/60123456789', ContactButtons::whatsappUrl('+60 12-345 6789'));
        $this->assertSame('https://wa.me/60123456789', ContactButtons::whatsappUrl('60123456789'));
        $this->assertSame('https://wa.me/6591234567', ContactButtons::whatsappUrl('+65 9123 4567'));
        $this->assertSame('https://wa.me/6591234567', ContactButtons::whatsappUrl('0065 9123 4567'));
        $this->assertNull(ContactButtons::whatsappUrl(null));
        $this->assertNull(ContactButtons::whatsappUrl('12345'));
        $this->assertSame('tel:+60123456789', ContactButtons::callUrl('+60 12-345 6789'));
        $this->assertNull(ContactButtons::callUrl(''));
    }

    public function test_home_screen_app_opens_inspireone(): void
    {
        $this->actingAs(User::factory()->withRole('super_admin')->create());
        $this->get('/admin')->assertOk()->assertSee('inspireone.webmanifest')->assertSee('css/inspireone.css?v=', false);

        $manifest = json_decode((string) file_get_contents(public_path('inspireone.webmanifest')), true, flags: JSON_THROW_ON_ERROR);
        foreach ([$manifest['start_url'], ...array_column($manifest['shortcuts'], 'url')] as $url) {
            $this->get($url)->assertOk();
        }
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path($icon['src']));
        }
    }

    public function test_every_menu_group_has_an_icon_on_phones(): void
    {
        $this->actingAs(User::factory()->withRole('super_admin')->create());

        $groups = collect(Filament::getPanel('admin')->getNavigationGroups())->map(fn ($group) => $group->getLabel())->values()->all();
        $this->assertSame($groups, array_keys(PhoneMenu::groupIcons()));
        $this->get('/admin')->assertOk()->assertSee('--mi-group-icon: url("data:image/svg+xml;base64,', false);
    }
}
