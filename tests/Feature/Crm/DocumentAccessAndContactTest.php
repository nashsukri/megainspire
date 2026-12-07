<?php

namespace Tests\Feature\Crm;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Crm\Enums\ContactMessageStatus;
use App\Modules\Crm\Models\ContactMessage;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Identity\Support\RoleName;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentAccessAndContactTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
        Storage::fake('local');
    }

    private function inquiryWithDocument(array $attributes = []): array
    {
        $inquiry = Inquiry::factory()->create($attributes);
        Storage::disk('local')->put('inquiries/2026/x/file.pdf', '%PDF-1.4 test');
        $document = $inquiry->documents()->create([
            'disk' => 'local', 'path' => 'inquiries/2026/x/file.pdf', 'original_name' => 'brief.pdf',
            'mime_type' => 'application/pdf', 'size' => 13, 'collection' => 'attachments',
        ]);

        return [$inquiry, $document];
    }

    public function test_guests_cannot_download_confidential_documents(): void
    {
        [, $document] = $this->inquiryWithDocument();

        $this->get("/admin/files/documents/{$document->id}")->assertRedirect('/admin/login');
    }

    public function test_authorised_staff_can_download_and_it_is_audited(): void
    {
        [$inquiry, $document] = $this->inquiryWithDocument();
        $sales = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();

        $this->actingAs($sales)->get("/admin/files/documents/{$document->id}")
            ->assertOk()
            ->assertDownload('brief.pdf')
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertDatabaseHas('audit_logs', ['event' => 'document_downloaded', 'auditable_id' => $inquiry->id, 'user_id' => $sales->id]);
    }

    public function test_consultants_can_only_download_files_of_their_assigned_inquiries(): void
    {
        $consultant = User::factory()->withRole(RoleName::EventConsultant->value)->create();
        [, $other] = $this->inquiryWithDocument();
        [, $mine] = $this->inquiryWithDocument(['assigned_to' => $consultant->id]);

        $this->actingAs($consultant)->get("/admin/files/documents/{$other->id}")->assertForbidden();
        $this->actingAs($consultant)->get("/admin/files/documents/{$mine->id}")->assertOk();
    }

    public function test_private_files_are_not_publicly_served(): void
    {
        $this->inquiryWithDocument();

        $this->get('/storage/inquiries/2026/x/file.pdf')->assertNotFound();
    }

    public function test_contact_form_stores_message_and_notifies_staff(): void
    {
        $sales = User::factory()->withRole(RoleName::SalesCrmOfficer->value)->create();

        $this->from('/contact-us')->post('/contact-us', [
            'name' => 'Daniel Lim',
            'email' => 'Daniel@Example.com',
            'message' => 'We would like to discuss a seminar series.',
            'privacy_consent' => '1',
            'company_website' => '',
            'form_token' => Crypt::encryptString((string) now()->subMinute()->timestamp),
        ])->assertRedirect('/contact-us')->assertSessionHas('success');

        $message = ContactMessage::sole();
        $this->assertSame('daniel@example.com', $message->email);
        $this->assertSame(ContactMessageStatus::New, $message->status);
        $this->assertSame(1, $sales->notifications()->count());
    }

    public function test_contact_form_validates_and_blocks_bots(): void
    {
        $this->post('/contact-us', ['name' => '', 'email' => 'x', 'message' => 'short', 'company_website' => 'bot'])
            ->assertSessionHasErrors(['name', 'email', 'message', 'privacy_consent', 'company_website', 'form_token']);

        $this->assertSame(0, ContactMessage::count());
        $this->assertSame(0, AuditLog::where('auditable_type', 'contact_message')->count());
    }
}
