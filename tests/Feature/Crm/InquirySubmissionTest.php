<?php

namespace Tests\Feature\Crm;

use App\Models\User;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Core\Enums\ConsentType;
use App\Modules\Core\Models\Document;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Models\Organisation;
use App\Modules\Crm\Notifications\InquiryReceivedConfirmation;
use App\Modules\Crm\Notifications\NewInquiryReceived;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class InquirySubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, BusinessDivisionSeeder::class]);
        Storage::fake('local');
        Notification::fake();
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'full_name' => '  Aina   Rahman ',
            'company_name' => 'Syarikat Contoh Sdn Bhd',
            'email' => 'Aina@Example.com',
            'phone' => '+60 12-345 6789',
            'business_division' => 'events',
            'service_id' => Service::whereRelation('division', 'slug', 'events')->where('slug', 'corporate-events')->value('id'),
            'includes_digital_solutions' => '1',
            'event_name' => 'Annual Dinner 2027',
            'proposed_date' => now()->addMonths(3)->toDateString(),
            'proposed_location' => 'Kuala Lumpur',
            'estimated_participants' => 300,
            'budget_range' => '50k_100k',
            'additional_requirements' => 'Gala dinner with stage and AV.',
            'privacy_consent' => '1',
            'marketing_consent' => '0',
            'company_website' => '',
            'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ], $overrides);
    }

    public function test_form_renders_divisions_services_and_a_spam_token(): void
    {
        $this->get('/get-a-proposal?division=education')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Inquiry/Create')
                ->has('divisions', 3)
                ->has('digitalServices', 9)
                ->has('budgetRanges', 7)
                ->where('defaults.business_division', 'education')
                ->has('formToken'));
    }

    public function test_successful_submission_runs_the_full_workflow(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 7));
        $sales = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();
        $consultant = User::factory()->withRole(RoleName::EventConsultant->value)->create();
        $file = UploadedFile::fake()->create('brief.pdf', 200, 'application/pdf');

        $response = $this->post('/get-a-proposal', $this->payload(['attachment' => $file]));

        $response->assertRedirect('/get-a-proposal/thank-you')->assertSessionHas('inquiry_reference', 'MI-LD-2026-00001');

        $inquiry = Inquiry::sole();
        $this->assertSame('MI-LD-2026-00001', $inquiry->reference_no);
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertSame('Aina Rahman', $inquiry->full_name);
        $this->assertSame('aina@example.com', $inquiry->email);
        $this->assertTrue($inquiry->includes_digital_solutions);
        $this->assertSame('events', $inquiry->division->slug);
        $this->assertSame('Syarikat Contoh Sdn Bhd', $inquiry->organisation->name);
        $this->assertSame($inquiry->organisation_id, $inquiry->customer->organisation_id);

        $this->assertSame(1, $inquiry->statusHistory()->count());
        $this->assertTrue($inquiry->consents()->where('consent_type', ConsentType::PrivacyPolicy)->where('granted', true)->exists());
        $this->assertTrue($inquiry->consents()->where('consent_type', ConsentType::Marketing)->where('granted', false)->exists());

        $document = $inquiry->documents()->sole();
        $this->assertSame('brief.pdf', $document->original_name);
        $this->assertStringStartsWith('inquiries/2026/MI-LD-2026-00001/', $document->path);
        $this->assertStringNotContainsString('brief', $document->path);
        Storage::disk('local')->assertExists($document->path);

        Notification::assertSentTo(new AnonymousNotifiable, InquiryReceivedConfirmation::class,
            fn ($n, $channels, $notifiable) => array_key_exists('aina@example.com', $notifiable->routes['mail']));
        Notification::assertSentTo($sales, NewInquiryReceived::class);
        Notification::assertNotSentTo($consultant, NewInquiryReceived::class);

        $this->get('/get-a-proposal/thank-you')
            ->assertInertia(fn (Assert $page) => $page->component('Public/Inquiry/ThankYou')->where('reference', 'MI-LD-2026-00001'));
    }

    public function test_admin_mailbox_from_settings_is_notified(): void
    {
        app(SettingsRepository::class)->set('contact.notification_email', 'sales@example.test');

        $this->post('/get-a-proposal', $this->payload())->assertRedirect();

        Notification::assertSentTo(new AnonymousNotifiable, NewInquiryReceived::class,
            fn ($n, $channels, $notifiable) => ($notifiable->routes['mail'] ?? null) === 'sales@example.test' && $channels === ['mail']);
    }

    public function test_bahasa_melayu_submission_redirects_to_the_bahasa_melayu_thank_you_page(): void
    {
        $this->post('/ms/get-a-proposal', $this->payload())->assertRedirect(url('/ms/get-a-proposal/thank-you'));
        $this->assertSame('ms', Inquiry::sole()->locale);
    }

    public function test_returning_customer_is_reused_and_references_increment(): void
    {
        $this->post('/get-a-proposal', $this->payload());
        $this->post('/get-a-proposal', $this->payload(['phone' => '+60 19-888 7777', 'company_name' => 'SYARIKAT CONTOH SDN BHD']));

        $this->assertSame(1, Customer::count());
        $this->assertSame('+60 19-888 7777', Customer::sole()->phone);
        $this->assertSame(2, Inquiry::count());
        $this->assertSame(1, Organisation::count());
        $this->assertStringEndsWith('-00002', Inquiry::latest('id')->first()->reference_no);
    }

    public function test_required_fields_and_consent_are_validated(): void
    {
        $this->post('/get-a-proposal', $this->payload([
            'full_name' => '', 'email' => 'not-an-email', 'phone' => 'abc', 'business_division' => '', 'privacy_consent' => '0',
        ]))->assertSessionHasErrors(['full_name', 'email', 'phone', 'business_division', 'privacy_consent']);

        $this->assertSame(0, Inquiry::count());
    }

    public function test_validation_messages_follow_the_visitor_language(): void
    {
        $this->from('/ms/get-a-proposal')
            ->post('/ms/get-a-proposal', $this->payload(['full_name' => '', 'privacy_consent' => '0']))
            ->assertSessionHasErrors([
                'full_name' => 'Ruangan nama penuh diperlukan.',
                'privacy_consent' => 'Sila bersetuju dengan Dasar Privasi supaya kami dapat memproses pertanyaan anda.',
            ]);
    }

    public function test_supporting_division_cannot_be_chosen_as_business_division(): void
    {
        $this->post('/get-a-proposal', $this->payload(['business_division' => 'digital-event-solutions', 'service_id' => null]))
            ->assertSessionHasErrors('business_division');
    }

    public function test_service_must_belong_to_the_division_or_digital_solutions(): void
    {
        $educationService = Service::whereRelation('division', 'slug', 'education')->value('id');
        $this->post('/get-a-proposal', $this->payload(['service_id' => $educationService]))->assertSessionHasErrors('service_id');

        $digitalService = Service::whereRelation('division', 'slug', 'digital-event-solutions')->value('id');
        $this->post('/get-a-proposal', $this->payload(['service_id' => $digitalService, 'includes_digital_solutions' => '0']))
            ->assertSessionHasNoErrors();
        $this->assertTrue(Inquiry::sole()->includes_digital_solutions);
    }

    public function test_past_dates_and_invalid_budget_are_rejected(): void
    {
        $this->post('/get-a-proposal', $this->payload(['proposed_date' => now()->subDay()->toDateString(), 'budget_range' => 'millions']))
            ->assertSessionHasErrors(['proposed_date', 'budget_range']);
    }

    public function test_dangerous_or_oversized_uploads_are_rejected(): void
    {
        $this->post('/get-a-proposal', $this->payload(['attachment' => UploadedFile::fake()->create('shell.php', 1, 'application/x-php')]))
            ->assertSessionHasErrors('attachment');
        $this->post('/get-a-proposal', $this->payload(['attachment' => UploadedFile::fake()->create('big.pdf', 20000, 'application/pdf')]))
            ->assertSessionHasErrors('attachment');

        $this->assertSame(0, Document::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_honeypot_and_time_trap_block_bots(): void
    {
        $this->post('/get-a-proposal', $this->payload(['company_website' => 'http://spam.example']))
            ->assertSessionHasErrors(SpamGuard::HONEYPOT_FIELD);
        $this->post('/get-a-proposal', $this->payload(['form_token' => SpamGuard::token()]))
            ->assertSessionHasErrors(SpamGuard::TOKEN_FIELD);
        $this->post('/get-a-proposal', $this->payload(['form_token' => 'tampered']))
            ->assertSessionHasErrors(SpamGuard::TOKEN_FIELD);

        $this->assertSame(0, Inquiry::count());
    }

    public function test_submissions_are_rate_limited(): void
    {
        foreach (range(1, 3) as $i) {
            $this->post('/get-a-proposal', $this->payload(['full_name' => '']))->assertStatus(302);
        }

        $this->post('/get-a-proposal', $this->payload())->assertStatus(429);
    }

    public function test_visitors_cannot_set_internal_fields(): void
    {
        $staff = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();

        $this->post('/get-a-proposal', $this->payload([
            'status' => 'confirmed', 'assigned_to' => $staff->id, 'reference_no' => 'HACKED', 'source' => 'admin', 'lost_reason' => 'x',
        ]))->assertRedirect();

        $inquiry = Inquiry::sole();
        $this->assertSame(InquiryStatus::New, $inquiry->status);
        $this->assertNull($inquiry->assigned_to);
        $this->assertStringStartsWith('MI-LD-', $inquiry->reference_no);
        $this->assertNull($inquiry->lost_reason);
    }

    public function test_thank_you_page_requires_a_fresh_submission(): void
    {
        $this->get('/get-a-proposal/thank-you')->assertRedirect('/get-a-proposal');
    }
}
