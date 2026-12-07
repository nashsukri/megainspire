<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\BclLinks\Pages\ManageBclLinks;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\RelationManagers\BclLinksRelationManager;
use App\Filament\Resources\PartnerCategories\Pages\ManagePartnerCategories;
use App\Models\User;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\BclEventMapping;
use App\Modules\Events\Models\Event;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use Database\Seeders\PartnerCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EventAndPartnerAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, PartnerCategorySeeder::class]);
        Filament::setCurrentPanel('admin');
    }

    private function actingAsRole(RoleName $role): User
    {
        $user = User::factory()->withRole($role->value)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_event_and_partner_screens_render(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $event = Event::factory()->create();
        Partner::factory()->create();

        foreach ([
            '/admin/events', '/admin/events?tab=upcoming', '/admin/events?tab=past', '/admin/events/create', '/admin/events/'.$event->id.'/edit',
            '/admin/bcl-links', '/admin/partner-categories', '/admin/partner-documents', '/admin/partner-status',
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin')->assertSee(['Upcoming Events', 'Past Events', 'BCL Registration Links', 'Approved Partners']);
        $this->get('/admin/events/'.$event->slug.'/edit')->assertNotFound();
    }

    public function test_event_gets_an_internal_id_and_only_bcl_links_are_accepted(): void
    {
        $this->actingAsRole(RoleName::ProjectCoordinator);
        $data = [
            'title' => 'Leadership Summit', 'slug' => 'leadership-summit', 'starts_at' => now()->addMonth()->format('Y-m-d H:i'),
            'registration_status' => RegistrationStatus::Open->value, 'status' => PublishStatus::Published->value,
        ];

        Livewire::test(CreateEvent::class)
            ->fillForm($data + ['bcl_event_url' => 'https://evil.example.com/pay'])
            ->call('create')
            ->assertHasFormErrors(['bcl_event_url']);

        Livewire::test(CreateEvent::class)
            ->fillForm($data + ['bcl_event_url' => 'http://main.bcl.my/e/summit'])
            ->call('create')
            ->assertHasFormErrors(['bcl_event_url']);

        Livewire::test(CreateEvent::class)
            ->fillForm($data + ['bcl_event_url' => 'https://main.bcl.my/e/summit'])
            ->call('create')
            ->assertHasNoFormErrors();

        $event = Event::sole();
        $this->assertMatchesRegularExpression('/^MI-EVT-\d{4}-\d{5}$/', $event->event_code);
        $this->get('/events/leadership-summit')->assertOk()->assertSee('https://main.bcl.my/e/summit', false);
    }

    public function test_bcl_links_are_validated_and_unique_per_type(): void
    {
        $this->actingAsRole(RoleName::ProjectCoordinator);
        $event = Event::factory()->create();

        Livewire::test(BclLinksRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
            ->callTableAction('create', data: ['link_type' => BclLinkType::Certificate->value, 'url' => 'https://phishing.test/cert'])
            ->assertHasTableActionErrors(['url']);

        Livewire::test(BclLinksRelationManager::class, ['ownerRecord' => $event, 'pageClass' => EditEvent::class])
            ->callTableAction('create', data: ['link_type' => BclLinkType::Certificate->value, 'url' => 'https://main.bcl.my/cert/x', 'is_active' => true])
            ->assertHasNoTableActionErrors();

        Livewire::test(ManageBclLinks::class)
            ->callAction('create', data: ['event_id' => $event->id, 'link_type' => BclLinkType::Certificate->value, 'url' => 'https://main.bcl.my/cert/y'])
            ->assertHasActionErrors(['link_type' => 'unique']);

        $this->assertSame(1, BclEventMapping::count());
    }

    public function test_viewers_cannot_change_events(): void
    {
        $this->actingAsRole(RoleName::FinanceOfficer);
        $event = Event::factory()->create();

        $this->get('/admin/events')->assertOk();
        $this->get('/admin/events/create')->assertForbidden();
        $this->get('/admin/events/'.$event->id.'/edit')->assertForbidden();
        Livewire::test(ListEvents::class)->assertCanSeeTableRecords([$event]);
    }

    public function test_partner_categories_in_use_cannot_be_deleted(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $used = PartnerCategory::orderBy('id')->first();
        $unused = PartnerCategory::orderByDesc('id')->first();
        Partner::factory()->create()->categories()->attach($used);

        Livewire::test(ManagePartnerCategories::class)
            ->assertTableActionHidden('delete', $used)
            ->assertTableActionVisible('delete', $unused);
    }
}
