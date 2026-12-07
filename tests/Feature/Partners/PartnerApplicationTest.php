<?php

namespace Tests\Feature\Partners;

use App\Models\User;
use App\Modules\Core\Enums\ConsentType;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Identity\Support\RoleName;
use App\Modules\Partners\Enums\PartnerDocumentType;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Modules\Partners\Models\PartnerDocument;
use App\Modules\Partners\Notifications\NewPartnerApplication;
use App\Modules\Partners\Notifications\PartnerApplicationReceived;
use Database\Seeders\PartnerCategorySeeder;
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

class PartnerApplicationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, PartnerCategorySeeder::class]);
        Storage::fake('local');
        Notification::fake();
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'applicant_type' => 'company',
            'name' => ' Bunyi   Hebat Sdn Bhd ',
            'ssm_registration_no' => '202301012345 (1500000-a)',
            'contact_person' => 'Hafiz Ismail',
            'email' => 'Hafiz@BunyiHebat.example',
            'phone' => '+60 12-345 6789',
            'website' => 'bunyihebat.example',
            'address' => 'No. 1, Jalan Contoh',
            'state' => 'selangor',
            'district' => 'Petaling',
            'postcode' => '47300',
            'categories' => PartnerCategory::whereIn('slug', ['audio-visual-provider', 'event-production-company'])->pluck('id')->all(),
            'coverage_areas' => ['selangor', 'kuala_lumpur'],
            'company_profile' => 'Sound, lighting and LED wall rental.',
            'terms_consent' => '1',
            'privacy_consent' => '1',
            'public_listing_consent' => '1',
            'marketing_consent' => '0',
            'company_website' => '',
            'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ], $overrides);
    }

    public function test_form_renders_categories_states_and_limits(): void
    {
        $this->get('/become-a-partner')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Partner/Create')
                ->has('categories', 14)
                ->has('states', 16)
                ->has('applicantTypes', 2)
                ->where('maxFiles', 5)
                ->has('formToken'));
    }

    public function test_successful_application_runs_the_full_workflow(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 8));
        $reviewer = User::factory()->withRole(RoleName::Administrator->value)->create();
        $sales = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();

        $response = $this->post('/become-a-partner', $this->payload([
            'company_profile_files' => [UploadedFile::fake()->create('profile.pdf', 300, 'application/pdf')],
            'portfolio_files' => [
                UploadedFile::fake()->image('stage-1.jpg'),
                UploadedFile::fake()->image('stage-2.png'),
            ],
            'rate_card_files' => [UploadedFile::fake()->create('rates.xlsx', 50, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')],
        ]));

        $response->assertRedirect('/become-a-partner/thank-you')->assertSessionHas('partner_reference', 'MI-PTN-2026-00001');

        $partner = Partner::sole();
        $this->assertSame('Bunyi Hebat Sdn Bhd', $partner->name);
        $this->assertSame('202301012345 (1500000-A)', $partner->ssm_registration_no);
        $this->assertSame('hafiz@bunyihebat.example', $partner->email);
        $this->assertSame('https://bunyihebat.example', $partner->website);
        $this->assertSame(PartnerStatus::PendingReview, $partner->status);
        $this->assertSame(['selangor', 'kuala_lumpur'], $partner->coverage_areas);
        $this->assertTrue($partner->public_listing_consent);
        $this->assertFalse($partner->is_publicly_listed, 'Never listed before approval.');
        $this->assertSame(2, $partner->categories()->count());
        $this->assertSame(1, $partner->statusHistory()->count());

        foreach ([ConsentType::Terms, ConsentType::PrivacyPolicy, ConsentType::PublicListing] as $type) {
            $this->assertTrue($partner->consents()->where('consent_type', $type)->where('granted', true)->exists(), $type->value);
        }
        $this->assertTrue($partner->consents()->where('consent_type', ConsentType::Marketing)->where('granted', false)->exists());

        $this->assertSame(4, $partner->documents()->count());
        $this->assertSame(2, $partner->documents()->where('type', PartnerDocumentType::Portfolio)->count());
        foreach ($partner->documents as $document) {
            $this->assertStringStartsWith('partners/2026/MI-PTN-2026-00001/', $document->path);
            $this->assertSame(64, strlen($document->checksum));
            Storage::disk('local')->assertExists($document->path);
        }

        Notification::assertSentTo(new AnonymousNotifiable, PartnerApplicationReceived::class,
            fn ($n, $channels, $notifiable) => array_key_exists('hafiz@bunyihebat.example', $notifiable->routes['mail']));
        Notification::assertSentTo($reviewer, NewPartnerApplication::class);
        Notification::assertNotSentTo($sales, NewPartnerApplication::class);

        $this->get('/become-a-partner/thank-you')
            ->assertInertia(fn (Assert $page) => $page->component('Public/Partner/ThankYou')->where('reference', 'MI-PTN-2026-00001'));
    }

    public function test_individuals_do_not_need_an_ssm_number_but_companies_do(): void
    {
        $this->post('/become-a-partner', $this->payload(['ssm_registration_no' => '']))
            ->assertSessionHasErrors('ssm_registration_no');

        $this->post('/become-a-partner', $this->payload(['applicant_type' => 'individual', 'name' => 'Aiman Emcee', 'ssm_registration_no' => '']))
            ->assertSessionHasNoErrors();

        $this->assertSame('individual', Partner::sole()->applicant_type->value);
    }

    public function test_required_fields_categories_coverage_and_consents_are_validated(): void
    {
        $this->post('/become-a-partner', $this->payload([
            'name' => '', 'email' => 'nope', 'state' => 'atlantis', 'district' => '', 'postcode' => '123',
            'categories' => [], 'coverage_areas' => ['mars'], 'terms_consent' => '0', 'privacy_consent' => '0',
        ]))->assertSessionHasErrors(['name', 'email', 'state', 'district', 'postcode', 'categories', 'coverage_areas.0', 'terms_consent', 'privacy_consent']);

        $this->post('/become-a-partner', $this->payload(['categories' => [999999]]))->assertSessionHasErrors('categories.0');

        $this->assertSame(0, Partner::count());
    }

    public function test_inactive_categories_cannot_be_chosen(): void
    {
        $category = PartnerCategory::where('slug', 'supplier')->first();
        $category->update(['is_active' => false]);

        $this->post('/become-a-partner', $this->payload(['categories' => [$category->id]]))->assertSessionHasErrors('categories.0');
    }

    public function test_dangerous_too_many_or_oversized_files_are_rejected(): void
    {
        $this->post('/become-a-partner', $this->payload(['supporting_files' => [UploadedFile::fake()->create('x.php', 1, 'application/x-php')]]))
            ->assertSessionHasErrors('supporting_files.0');

        $this->post('/become-a-partner', $this->payload(['portfolio_files' => array_map(fn ($i) => UploadedFile::fake()->image("p{$i}.jpg"), range(1, 6))]))
            ->assertSessionHasErrors('portfolio_files');

        config(['inspireone.uploads.partner_max_total_kb' => 1000]);
        $this->post('/become-a-partner', $this->payload([
            'portfolio_files' => [UploadedFile::fake()->create('a.pdf', 600, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 600, 'application/pdf')],
        ]))->assertSessionHasErrors('supporting_files');

        $this->assertSame(0, PartnerDocument::count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_repeat_applications_are_accepted_but_flagged_for_reviewers(): void
    {
        $this->post('/become-a-partner', $this->payload())->assertSessionHasNoErrors();
        $this->post('/become-a-partner', $this->payload(['email' => 'other@bunyihebat.example']))->assertSessionHasNoErrors();

        $latest = Partner::latest('id')->first();
        $this->assertStringEndsWith('-00002', $latest->reference_no);
        $this->assertStringContainsString(Partner::oldest('id')->first()->reference_no, $latest->internal_notes);
    }

    public function test_spam_protection_applies(): void
    {
        $this->post('/become-a-partner', $this->payload(['company_website' => 'http://spam.example']))
            ->assertSessionHasErrors(SpamGuard::HONEYPOT_FIELD);
        $this->post('/become-a-partner', $this->payload(['form_token' => SpamGuard::token()]))
            ->assertSessionHasErrors(SpamGuard::TOKEN_FIELD);

        $this->assertSame(0, Partner::count());
    }

    public function test_thank_you_page_requires_a_fresh_submission(): void
    {
        $this->get('/become-a-partner/thank-you')->assertRedirect('/become-a-partner');
    }

    public function test_applicants_cannot_approve_or_list_themselves(): void
    {
        $this->post('/become-a-partner', $this->payload([
            'status' => 'approved', 'is_publicly_listed' => '1', 'reviewed_by' => 1, 'reference_no' => 'HACKED', 'internal_notes' => 'x',
        ]))->assertRedirect();

        $partner = Partner::sole();
        $this->assertSame(PartnerStatus::PendingReview, $partner->status);
        $this->assertFalse((bool) $partner->is_publicly_listed);
        $this->assertNull($partner->reviewed_by);
        $this->assertStringStartsWith('MI-PTN-', $partner->reference_no);
        $this->assertFalse(Partner::publiclyVisible()->exists());
    }
}
