<?php

namespace Tests\Feature\Partners;

use App\Models\User;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Actions\ChangePartnerStatus;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Notifications\PartnerStatusUpdated;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PartnerReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private ChangePartnerStatus $action;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Notification::fake();
        $this->action = app(ChangePartnerStatus::class);
        $this->reviewer = User::factory()->withRole(RoleName::Administrator->value)->create();
    }

    public function test_reviewer_can_verify_approve_and_list_a_consenting_partner(): void
    {
        $partner = Partner::factory()->create(['public_listing_consent' => true]);

        $this->action->handle($partner, PartnerStatus::UnderVerification, $this->reviewer, 'Checking SSM');
        $this->action->handle($partner, PartnerStatus::Approved, $this->reviewer);
        $this->action->setListing($partner, true, $this->reviewer);

        $partner->refresh();
        $this->assertSame(PartnerStatus::Approved, $partner->status);
        $this->assertNotNull($partner->approved_at);
        $this->assertSame($this->reviewer->id, $partner->reviewed_by);
        $this->assertSame(2, $partner->statusHistory()->count());
        $this->assertTrue(Partner::publiclyVisible()->whereKey($partner->id)->exists());

        Notification::assertSentTo(new AnonymousNotifiable, PartnerStatusUpdated::class, fn ($n) => $n->status === PartnerStatus::Approved);
        Notification::assertSentToTimes(new AnonymousNotifiable, PartnerStatusUpdated::class, 1);
    }

    public function test_partners_without_listing_consent_or_approval_are_never_listed(): void
    {
        $noConsent = Partner::factory()->approved(listed: false)->create();
        $pending = Partner::factory()->create(['public_listing_consent' => true]);

        foreach ([$noConsent, $pending] as $partner) {
            try {
                $this->action->setListing($partner, true, $this->reviewer);
                $this->fail('Listing should have been refused.');
            } catch (ValidationException) {
                $this->assertFalse($partner->fresh()->is_publicly_listed);
            }
        }

        $this->assertSame(0, Partner::publiclyVisible()->count());
    }

    public function test_rejection_and_suspension_require_a_reason_and_delist(): void
    {
        $partner = Partner::factory()->approved()->create();

        $this->expectException(ValidationException::class);
        try {
            $this->action->handle($partner, PartnerStatus::Suspended, $this->reviewer, '  ');
        } finally {
            $this->assertSame(PartnerStatus::Approved, $partner->fresh()->status);
        }
    }

    public function test_suspension_removes_the_public_listing(): void
    {
        $partner = Partner::factory()->approved()->create();

        $this->action->handle($partner, PartnerStatus::Suspended, $this->reviewer, 'Expired licence', notifyApplicant: false);

        $this->assertFalse($partner->fresh()->is_publicly_listed);
        $this->assertSame('Expired licence', $partner->statusHistory()->first()->remarks);
        Notification::assertNothingSent();
    }

    public function test_invalid_transitions_are_refused(): void
    {
        $partner = Partner::factory()->create(['status' => PartnerStatus::Rejected]);

        $this->expectException(ValidationException::class);
        $this->action->handle($partner, PartnerStatus::Approved, $this->reviewer);
    }

    public function test_rejected_applications_can_be_reopened(): void
    {
        $partner = Partner::factory()->create(['status' => PartnerStatus::Rejected]);

        $this->action->handle($partner, PartnerStatus::PendingReview, $this->reviewer, 'New documents received');

        $this->assertSame(PartnerStatus::PendingReview, $partner->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_users_without_review_permission_are_refused_on_the_backend(): void
    {
        $partner = Partner::factory()->create();

        foreach ([RoleName::SalesCrmOfficer, RoleName::FinanceOfficer, RoleName::Partner] as $role) {
            $user = User::factory()->withRole($role->value)->create();
            try {
                $this->action->handle($partner, PartnerStatus::Approved, $user);
                $this->fail("{$role->value} should not be able to approve partners.");
            } catch (AuthorizationException) {
                $this->assertSame(PartnerStatus::PendingReview, $partner->fresh()->status);
            }
        }
    }
}
