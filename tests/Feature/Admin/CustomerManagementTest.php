<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Resources\Inquiries\Pages\ListInquiries;
use App\Filament\Resources\Inquiries\Pages\ViewInquiry;
use App\Filament\Resources\InquiryActivities\Pages\ListInquiryActivities;
use App\Models\User;
use App\Modules\Crm\Actions\AssignInquiry;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\ContactMessageStatus;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\ContactMessage;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Models\InquiryActivity;
use App\Modules\Crm\Notifications\InquiryAssigned;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Filament::setCurrentPanel('admin');
        Notification::fake();
    }

    private function user(RoleName $role): User
    {
        return User::factory()->withRole($role->value)->create();
    }

    public function test_customer_management_screens_render_for_a_sales_officer(): void
    {
        $this->actingAs($this->user(RoleName::SalesCrmOfficer));
        $inquiry = Inquiry::factory()->create();
        $message = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hello', 'status' => ContactMessageStatus::New]);

        foreach ([
            '/admin/inquiries', '/admin/inquiries?tab=unassigned', '/admin/inquiries/'.$inquiry->id,
            '/admin/follow-ups', '/admin/inquiry-status',
            '/admin/customers', '/admin/customers/create', '/admin/customers/'.$inquiry->customer_id, '/admin/customers/'.$inquiry->customer_id.'/edit',
            '/admin/organisations', '/admin/organisations/create',
            '/admin/contact-messages', '/admin/contact-messages/'.$message->id,
        ] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/inquiries/create')->assertNotFound();
        $this->get('/admin')->assertSee('Lead Assignment');
    }

    public function test_consultant_only_sees_inquiries_assigned_to_them(): void
    {
        $consultant = $this->user(RoleName::EventConsultant);
        $mine = Inquiry::factory()->create(['assigned_to' => $consultant->id, 'status' => InquiryStatus::Assigned]);
        $other = Inquiry::factory()->create();
        InquiryActivity::create(['inquiry_id' => $other->id, 'user_id' => $this->user(RoleName::SalesCrmOfficer)->id, 'type' => ActivityType::Note, 'body' => 'secret']);
        $this->actingAs($consultant);

        Livewire::test(ListInquiries::class, ['activeTab' => 'all'])
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$other]);
        $this->get('/admin/inquiries/'.$other->id)->assertNotFound();
        $this->get('/admin/inquiries/'.$mine->id)->assertOk();
        $this->get('/admin')->assertDontSee('Lead Assignment');

        Livewire::test(ListInquiryActivities::class, ['activeTab' => 'all'])->assertCountTableRecords(0);

        Livewire::test(ViewInquiry::class, ['record' => $mine->id])->assertActionHidden('assign');
        $this->expectException(AuthorizationException::class);
        app(AssignInquiry::class)->handle($mine, $consultant, $consultant);
    }

    public function test_sales_officer_assigns_a_lead_and_the_assignee_is_notified(): void
    {
        $sales = $this->user(RoleName::SalesCrmOfficer);
        $consultant = $this->user(RoleName::EventConsultant);
        $partnerUser = $this->user(RoleName::Partner);
        $inquiry = Inquiry::factory()->create();
        $this->actingAs($sales);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('assign', ['assigned_to' => $partnerUser->id]);
        $this->assertNull($inquiry->fresh()->assigned_to);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('assign', ['assigned_to' => $consultant->id])
            ->assertHasNoActionErrors();

        $inquiry->refresh();
        $this->assertSame($consultant->id, $inquiry->assigned_to);
        $this->assertSame(InquiryStatus::Assigned, $inquiry->status);
        $this->assertSame(InquiryStatus::Assigned, $inquiry->statusHistory()->first()->to_status);
        Notification::assertSentTo($consultant, InquiryAssigned::class);
    }

    public function test_status_changes_follow_the_rules(): void
    {
        $this->actingAs($this->user(RoleName::SalesCrmOfficer));
        $inquiry = Inquiry::factory()->create();

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('changeStatus', ['status' => 'lost', 'remarks' => ''])
            ->assertHasActionErrors(['remarks' => 'required']);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('changeStatus', ['status' => 'lost', 'remarks' => 'Budget not approved']);

        $inquiry->refresh();
        $this->assertSame(InquiryStatus::Lost, $inquiry->status);
        $this->assertSame('Budget not approved', $inquiry->lost_reason);
        $this->assertNotNull($inquiry->closed_at);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('changeStatus', ['status' => 'qualified']);
        $this->assertNull($inquiry->fresh()->closed_at);
        $this->assertNull($inquiry->fresh()->lost_reason);
    }

    public function test_logging_a_call_marks_the_inquiry_contacted_and_follow_ups_can_be_completed(): void
    {
        $consultant = $this->user(RoleName::EventConsultant);
        $inquiry = Inquiry::factory()->create(['assigned_to' => $consultant->id, 'status' => InquiryStatus::Assigned]);
        $this->actingAs($consultant);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('logActivity', ['type' => 'call', 'subject' => 'Intro call', 'body' => 'Discussed scope'])
            ->assertHasNoActionErrors();
        $this->assertSame(InquiryStatus::Contacted, $inquiry->fresh()->status);
        $this->assertNotNull($inquiry->fresh()->last_contacted_at);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('logActivity', ['type' => 'follow_up', 'subject' => 'Send proposal', 'due_at' => null])
            ->assertHasActionErrors(['due_at' => 'required']);

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->callAction('logActivity', ['type' => 'follow_up', 'subject' => 'Send proposal', 'due_at' => now()->addDay()->format('Y-m-d H:i')]);
        $followUp = InquiryActivity::where('type', ActivityType::FollowUp)->sole();
        $this->assertNull($followUp->completed_at);

        Livewire::test(ListInquiryActivities::class)
            ->assertCanSeeTableRecords([$followUp])
            ->callTableAction('complete', $followUp);
        $this->assertNotNull($followUp->fresh()->completed_at);
    }

    public function test_management_can_view_but_not_update_inquiries(): void
    {
        $this->actingAs($this->user(RoleName::Management));
        $inquiry = Inquiry::factory()->create();

        Livewire::test(ViewInquiry::class, ['record' => $inquiry->id])
            ->assertActionHidden('changeStatus')
            ->assertActionHidden('logActivity')
            ->assertActionVisible('assign');
        $this->get('/admin/customers/create')->assertForbidden();
    }

    public function test_opening_a_contact_message_marks_it_read(): void
    {
        $this->actingAs($this->user(RoleName::SalesCrmOfficer));
        $message = ContactMessage::create(['name' => 'A', 'email' => 'a@example.com', 'message' => 'Hello', 'status' => ContactMessageStatus::New]);

        Livewire::test(ViewContactMessage::class, ['record' => $message->id])->callAction('markReplied');

        $this->assertSame(ContactMessageStatus::Replied, $message->fresh()->status);
        $this->assertNotNull($message->fresh()->handled_by);
    }

    public function test_roles_without_customer_access_are_refused(): void
    {
        $this->actingAs($this->user(RoleName::ProjectCoordinator));

        $this->get('/admin/customers')->assertForbidden();
        $this->get('/admin/contact-messages')->assertForbidden();
        $this->assertSame(0, Customer::count());
    }
}
