<?php

namespace App\Modules\Partners\Actions;

use App\Models\User;
use App\Modules\Core\Enums\ConsentType;
use App\Modules\Core\Services\PrivateFileStore;
use App\Modules\Core\Services\ReferenceNumberGenerator;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Notifications\NewPartnerApplication;
use App\Modules\Partners\Notifications\PartnerApplicationReceived;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Handles a public partner application end to end:
 * reference MI-PTN-YYYY-00001 → partner, categories, status history, consents and
 * private documents (one transaction) → acknowledge applicant and alert reviewers.
 *
 * Applications always start as Pending Review and are never publicly listed until approved.
 */
class SubmitPartnerApplication
{
    public function __construct(
        private readonly ReferenceNumberGenerator $references,
        private readonly PrivateFileStore $files,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @param  array<string, mixed>  $data  validated input
     * @param  array<string, list<UploadedFile>>  $documents  document type => files
     */
    public function handle(array $data, array $documents, Request $request): Partner
    {
        /** @var list<array{disk: string, path: string}> $stored */
        $stored = [];

        try {
            $partner = DB::transaction(function () use ($data, $documents, $request, &$stored): Partner {
                $reference = $this->references->nextPartnerReference();

                $partner = Partner::query()->create([
                    'reference_no' => $reference,
                    'applicant_type' => $data['applicant_type'],
                    'name' => $data['name'],
                    'ssm_registration_no' => $data['ssm_registration_no'] ?? null,
                    'contact_person' => $data['contact_person'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'address' => $data['address'],
                    'state' => $data['state'],
                    'district' => $data['district'],
                    'postcode' => $data['postcode'] ?? null,
                    'coverage_areas' => array_values(array_unique($data['coverage_areas'])),
                    'company_profile' => $data['company_profile'] ?? null,
                    'website' => $data['website'] ?? null,
                    'locale' => app()->getLocale(),
                    'status' => PartnerStatus::PendingReview,
                    'public_listing_consent' => (bool) ($data['public_listing_consent'] ?? false),
                    'is_publicly_listed' => false,
                    'internal_notes' => $this->duplicateNote($data),
                    'ip_address' => $request->ip(),
                    'user_agent' => Str::limit((string) $request->userAgent(), 500, ''),
                ]);

                $partner->categories()->sync(array_map('intval', $data['categories']));

                $partner->statusHistory()->create([
                    'from_status' => null,
                    'to_status' => PartnerStatus::PendingReview->value,
                    'remarks' => 'Submitted via website',
                ]);

                $partner->recordConsent(ConsentType::Terms, true, $request);
                $partner->recordConsent(ConsentType::PrivacyPolicy, true, $request, __('I agree to the Privacy Policy and consent to Mega Inspire processing my data to review this application and to contact me about suitable projects.'));
                $partner->recordConsent(ConsentType::PublicListing, (bool) ($data['public_listing_consent'] ?? false), $request);
                $partner->recordConsent(ConsentType::Marketing, (bool) ($data['marketing_consent'] ?? false), $request);

                foreach ($documents as $type => $files) {
                    foreach ($files as $file) {
                        $meta = $this->files->store($file, 'partners/'.now()->format('Y').'/'.$reference);
                        $stored[] = $meta;
                        $partner->documents()->create($meta + ['type' => $type]);
                    }
                }

                return $partner;
            });
        } catch (Throwable $e) {
            // Never leave orphaned confidential files behind when the transaction rolls back.
            foreach ($stored as $meta) {
                Storage::disk($meta['disk'])->delete($meta['path']);
            }
            throw $e;
        }

        $this->notify($partner);

        return $partner;
    }

    /**
     * Repeat applications are accepted (the public form never reveals whether an email is known)
     * but flagged for reviewers.
     *
     * @param  array<string, mixed>  $data
     */
    private function duplicateNote(array $data): ?string
    {
        $previous = Partner::withTrashed()
            ->where(fn ($q) => $q->where('email', $data['email'])
                ->when($data['ssm_registration_no'] ?? null, fn ($q, $ssm) => $q->orWhere('ssm_registration_no', $ssm)))
            ->orderByDesc('id')
            ->pluck('reference_no');

        return $previous->isEmpty() ? null : 'Possible duplicate of: '.$previous->implode(', ');
    }

    private function notify(Partner $partner): void
    {
        Notification::route('mail', [$partner->email => $partner->contact_person])
            ->notify((new PartnerApplicationReceived($partner))->locale($partner->locale));

        $reviewers = User::query()->where('is_active', true)->permission('partners.review')->get();
        if ($reviewers->isNotEmpty()) {
            Notification::send($reviewers, new NewPartnerApplication($partner));
        }

        $mailbox = $this->settings->get('contact.notification_email') ?: config('inspireone.notify_email');
        if ($mailbox && filter_var($mailbox, FILTER_VALIDATE_EMAIL)) {
            Notification::route('mail', $mailbox)->notify(new NewPartnerApplication($partner, mailOnly: true));
        }
    }
}
