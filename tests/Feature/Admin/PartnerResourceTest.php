<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Filament\Resources\Partners\Pages\ViewPartner;
use App\Filament\Resources\Partners\RelationManagers\DocumentsRelationManager;
use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Notifications\PartnerStatusUpdated;
use Database\Seeders\PartnerCategorySeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class PartnerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, PartnerCategorySeeder::class]);
        Filament::setCurrentPanel('admin');
        Notification::fake();
    }

    private function actingAsRole(RoleName $role): User
    {
        $user = User::factory()->withRole($role->value)->create();
        $this->actingAs($user);

        return $user;
    }

    public function test_pending_applications_are_listed_first_with_a_navigation_badge(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $pending = Partner::factory()->count(2)->create();
        $approved = Partner::factory()->approved()->create();

        $this->get('/admin/partners')->assertOk()->assertSee('Partner Applications');

        Livewire::test(ListPartners::class)
            ->assertCanSeeTableRecords($pending)
            ->assertCanNotSeeTableRecords([$approved])
            ->set('activeTab', 'approved')
            ->assertCanSeeTableRecords([$approved]);
    }

    public function test_administrator_approves_an_application_from_the_review_screen(): void
    {
        $admin = $this->actingAsRole(RoleName::Administrator);
        $partner = Partner::factory()->create(['public_listing_consent' => true]);

        $this->get("/admin/partners/{$partner->id}")->assertOk()->assertSee($partner->reference_no);

        Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
            ->assertActionVisible('approve')
            ->assertActionHidden('suspend')
            ->callAction('approve', data: ['remarks' => 'Documents verified', 'notify_applicant' => true])
            ->assertHasNoActionErrors();

        $partner->refresh();
        $this->assertSame(PartnerStatus::Approved, $partner->status);
        $this->assertSame($admin->id, $partner->reviewed_by);
        Notification::assertSentTo(new AnonymousNotifiable, PartnerStatusUpdated::class);

        Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
            ->callAction('listing');
        $this->assertTrue($partner->fresh()->is_publicly_listed);
    }

    public function test_rejection_requires_a_reason(): void
    {
        $this->actingAsRole(RoleName::Management);
        $partner = Partner::factory()->create();

        Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
            ->callAction('reject', data: ['remarks' => ''])
            ->assertHasActionErrors(['remarks' => 'required']);

        $this->assertSame(PartnerStatus::PendingReview, $partner->fresh()->status);
    }

    public function test_roles_without_review_permission_can_view_but_not_decide_or_edit(): void
    {
        $this->actingAsRole(RoleName::SalesCrmOfficer);
        $partner = Partner::factory()->create();

        $this->get("/admin/partners/{$partner->id}")->assertOk();
        $this->get("/admin/partners/{$partner->id}/edit")->assertForbidden();

        Livewire::test(ViewPartner::class, ['record' => $partner->getRouteKey()])
            ->assertActionHidden('approve')
            ->assertActionHidden('reject');
    }

    public function test_partners_cannot_be_created_from_the_admin(): void
    {
        $this->actingAsRole(RoleName::SuperAdmin);

        $this->get('/admin/partners/create')->assertNotFound();
        $this->assertFalse(auth()->user()->can('create', Partner::class));
    }

    public function test_staff_can_correct_details_but_not_status_or_consent(): void
    {
        $this->actingAsRole(RoleName::Administrator);
        $partner = Partner::factory()->create(['district' => 'Old']);
        $partner->categories()->sync([PartnerCategory::value('id')]);

        Livewire::test(EditPartner::class, ['record' => $partner->getRouteKey()])
            ->fillForm(['district' => 'Petaling', 'internal_notes' => 'Called applicant'])
            ->call('save')
            ->assertHasNoFormErrors();

        $partner->refresh();
        $this->assertSame('Petaling', $partner->district);
        $this->assertSame(PartnerStatus::PendingReview, $partner->status);
    }

    public function test_document_download_link_respects_permissions(): void
    {
        $partner = Partner::factory()->create();
        $partner->documents()->create([
            'type' => 'rate_card', 'disk' => 'local', 'path' => 'partners/x/file.pdf',
            'original_name' => 'rates.pdf', 'mime_type' => 'application/pdf', 'size' => 1000,
        ]);

        $this->actingAsRole(RoleName::FinanceOfficer);
        Livewire::test(DocumentsRelationManager::class, ['ownerRecord' => $partner, 'pageClass' => ViewPartner::class])
            ->assertTableActionVisible('download', $partner->documents->first());

        $this->actingAsRole(RoleName::SalesCrmOfficer);
        Livewire::test(DocumentsRelationManager::class, ['ownerRecord' => $partner, 'pageClass' => ViewPartner::class])
            ->assertTableActionHidden('download', $partner->documents->first());
        $this->get(route('files.partner-document', $partner->documents->first()))->assertForbidden();
    }
}
