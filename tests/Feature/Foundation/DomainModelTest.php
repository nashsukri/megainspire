<?php

namespace Tests\Feature\Foundation;

use App\Models\User;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_inquiry_status_transitions_are_recorded_in_history(): void
    {
        $inquiry = Inquiry::factory()->create();
        $user = User::factory()->create();

        $inquiry->transitionTo(InquiryStatus::Contacted, $user, 'Called client');
        $inquiry->transitionTo(InquiryStatus::Lost, $user, 'Budget');

        $this->assertSame(InquiryStatus::Lost, $inquiry->fresh()->status);
        $this->assertNotNull($inquiry->fresh()->closed_at);
        $this->assertSame(2, $inquiry->statusHistory()->count());
        $this->assertSame(InquiryStatus::Contacted, $inquiry->statusHistory()->oldest('id')->first()->to_status);
    }

    public function test_assigning_a_new_inquiry_moves_it_to_assigned(): void
    {
        $inquiry = Inquiry::factory()->create();
        $consultant = User::factory()->create();

        $inquiry->assignTo($consultant);

        $this->assertSame(InquiryStatus::Assigned, $inquiry->fresh()->status);
        $this->assertTrue($inquiry->fresh()->assignee->is($consultant));
    }

    public function test_partner_is_only_publicly_visible_when_approved_and_consented(): void
    {
        Partner::factory()->create();                         // pending
        Partner::factory()->approved(listed: false)->create(); // approved, no consent
        $visible = Partner::factory()->approved()->create();

        $this->assertSame([$visible->id], Partner::publiclyVisible()->pluck('id')->all());
    }

    public function test_suspending_a_partner_removes_public_listing(): void
    {
        $partner = Partner::factory()->approved()->create();

        $partner->transitionTo(PartnerStatus::Suspended, null, 'Quality issue');

        $this->assertFalse($partner->fresh()->is_publicly_listed);
        $this->assertSame(1, $partner->statusHistory()->count());
    }

    public function test_only_published_portfolio_projects_with_content_are_displayable(): void
    {
        PortfolioProject::factory()->draft()->create();
        PortfolioProject::factory()->create(['summary' => null, 'description' => null]);
        PortfolioProject::factory()->create(['published_at' => now()->addWeek()]);
        $shown = PortfolioProject::factory()->create();

        $this->assertSame([$shown->id], PortfolioProject::displayable()->pluck('id')->all());
    }

    public function test_upcoming_events_exclude_drafts_and_past_events(): void
    {
        Event::factory()->draft()->create();
        Event::factory()->past()->create();
        $upcoming = Event::factory()->create();

        $this->assertSame([$upcoming->id], Event::upcoming()->pluck('id')->all());
        $this->assertSame(PublishStatus::Published, $upcoming->status);
    }

    public function test_registration_url_requires_open_registration_and_a_bcl_host(): void
    {
        $open = Event::factory()->create(['bcl_event_url' => 'https://main.bcl.my/some-event']);
        $closed = Event::factory()->create(['registration_status' => RegistrationStatus::Closed]);
        $foreign = Event::factory()->create(['bcl_event_url' => 'https://evil.example.com/phish']);
        $insecure = Event::factory()->create(['bcl_event_url' => 'http://main.bcl.my/x']);

        $this->assertSame('https://main.bcl.my/some-event', $open->registrationUrl());
        $this->assertNull($closed->registrationUrl());
        $this->assertNull($foreign->registrationUrl());
        $this->assertNull($insecure->registrationUrl());
    }

    public function test_changes_are_audited_without_sensitive_fields(): void
    {
        $user = User::factory()->create();
        $user->update(['name' => 'Renamed', 'password' => 'another-secret']);

        $log = AuditLog::where('event', 'updated')->where('auditable_type', 'user')->latest('id')->first();

        $this->assertSame(['name' => 'Renamed'], $log->new_values);
        $this->assertArrayNotHasKey('password', AuditLog::where('event', 'created')->where('auditable_type', 'user')->first()->new_values);
    }
}
