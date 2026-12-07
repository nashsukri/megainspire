<?php

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Core\Enums\ConsentType;
use App\Modules\Core\Services\PrivateFileStore;
use App\Modules\Core\Services\ReferenceNumberGenerator;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Models\Organisation;
use App\Modules\Crm\Notifications\InquiryReceivedConfirmation;
use App\Modules\Crm\Notifications\NewInquiryReceived;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Handles a public inquiry end to end:
 * validate (FormRequest) → reference MI-LD-YYYY-00001 → save customer/organisation/inquiry,
 * status history, consent and private attachment (one transaction) → notify customer and staff.
 */
class SubmitInquiry
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
        private readonly PrivateFileStore $files,
        private readonly SettingsRepository $settings,
    ) {}

    /** @param array<string, mixed> $data validated input */
    public function handle(array $data, BusinessDivision $division, Request $request): Inquiry
    {
        $storedPath = null;

        try {
            $inquiry = DB::transaction(function () use ($data, $division, $request, &$storedPath): Inquiry {
                $organisation = $this->resolveOrganisation($data['company_name'] ?? null);
                $customer = $this->resolveCustomer($data, $organisation);

                $service = isset($data['service_id']) ? Service::query()->with('division')->find($data['service_id']) : null;
                $digital = (bool) ($data['includes_digital_solutions'] ?? false)
                    || $service?->division?->slug === 'digital-event-solutions';

                $inquiry = Inquiry::query()->create([
                    'reference_no' => $this->references->nextInquiryReference(),
                    'customer_id' => $customer->getKey(),
                    'organisation_id' => $organisation?->getKey(),
                    'business_division_id' => $division->getKey(),
                    'service_id' => $service?->getKey(),
                    'includes_digital_solutions' => $digital,
                    'full_name' => $data['full_name'],
                    'company_name' => $data['company_name'] ?? null,
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'event_name' => $data['event_name'] ?? null,
                    'proposed_date' => $data['proposed_date'] ?? null,
                    'proposed_location' => $data['proposed_location'] ?? null,
                    'estimated_participants' => $data['estimated_participants'] ?? null,
                    'budget_range' => $data['budget_range'] ?? null,
                    'additional_requirements' => $data['additional_requirements'] ?? null,
                    'status' => InquiryStatus::New,
                    'source' => 'website',
                    'locale' => app()->getLocale(),
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                ]);

                $inquiry->statusHistory()->create(['from_status' => null, 'to_status' => InquiryStatus::New->value, 'remarks' => 'Submitted via website']);

                $inquiry->recordConsent(ConsentType::PrivacyPolicy, true, $request, __('I agree to the Privacy Policy and consent to Mega Inspire processing my personal data to respond to this inquiry.'));
                $inquiry->recordConsent(ConsentType::Marketing, (bool) ($data['marketing_consent'] ?? false), $request);

                if (($data['attachment'] ?? null) instanceof UploadedFile) {
                    $stored = $this->files->store($data['attachment'], 'inquiries/'.now()->format('Y').'/'.$inquiry->reference_no);
                    $storedPath = $stored;
                    $inquiry->documents()->create($stored + ['collection' => 'attachments']);
                }

                return $inquiry;
            });
        } catch (Throwable $e) {
            // Never leave orphaned confidential files behind when the transaction rolls back.
            if ($storedPath) {
                Storage::disk($storedPath['disk'])->delete($storedPath['path']);
            }
            throw $e;
        }

        $this->notify($inquiry);

        return $inquiry;
    }

    private function resolveOrganisation(?string $name): ?Organisation
    {
        if (! $name) {
            return null;
        }

        return Organisation::query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            ?? Organisation::query()->create(['name' => $name]);
    }

    /** @param array<string, mixed> $data */
    private function resolveCustomer(array $data, ?Organisation $organisation): Customer
    {
        $customer = Customer::query()->where('email', $data['email'])->lockForUpdate()->first();

        if (! $customer) {
            return Customer::query()->create([
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'organisation_id' => $organisation?->getKey(),
                'source' => 'website',
            ]);
        }

        // Keep the latest contact details; never detach an existing organisation.
        $customer->fill(['full_name' => $data['full_name'], 'phone' => $data['phone']]);
        $customer->organisation_id ??= $organisation?->getKey();
        $customer->save();

        return $customer;
    }

    private function notify(Inquiry $inquiry): void
    {
        Notification::route('mail', [$inquiry->email => $inquiry->full_name])
            ->notify((new InquiryReceivedConfirmation($inquiry))->locale($inquiry->locale));

        $staff = User::query()->where('is_active', true)->permission('inquiries.assign')->get();
        if ($staff->isNotEmpty()) {
            Notification::send($staff, new NewInquiryReceived($inquiry));
        }

        $mailbox = $this->settings->get('contact.notification_email') ?: config('inspireone.notify_email');
        if ($mailbox && filter_var($mailbox, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $mailbox)->notify(new NewInquiryReceived($inquiry, mailOnly: true));
        }
    }
}
