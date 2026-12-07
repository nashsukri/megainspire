<?php

namespace App\Http\Requests\Public;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Partners\Enums\ApplicantType;
use App\Modules\Partners\Enums\PartnerDocumentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/** Server-side validation for the public "Become a Partner" application. */
class StorePartnerApplicationRequest extends FormRequest
{
    /** Form field => document type. Each field accepts several files. */
    public const DOCUMENT_FIELDS = [
        'company_profile_files' => PartnerDocumentType::CompanyProfile,
        'portfolio_files' => PartnerDocumentType::Portfolio,
        'rate_card_files' => PartnerDocumentType::RateCard,
        'supporting_files' => PartnerDocumentType::Supporting,
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $website = $this->squish('website');
        if ($website && ! preg_match('#^https?://#i', $website)) {
            $website = 'https://'.$website;
        }

        $this->merge([
            'name' => $this->squish('name'),
            'ssm_registration_no' => ($ssm = $this->squish('ssm_registration_no')) ? strtoupper($ssm) : null,
            'contact_person' => $this->squish('contact_person'),
            'email' => strtolower((string) $this->squish('email')) ?: null,
            'phone' => $this->squish('phone'),
            'district' => $this->squish('district'),
            'postcode' => $this->squish('postcode'),
            'website' => $website,
            'public_listing_consent' => $this->boolean('public_listing_consent'),
            'marketing_consent' => $this->boolean('marketing_consent'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $file = File::types(config('inspireone.uploads.mimes'))->max(config('inspireone.uploads.max_kb'));
        $maxFiles = (int) config('inspireone.uploads.partner_max_files');

        $documents = [];
        foreach (array_keys(self::DOCUMENT_FIELDS) as $field) {
            $documents[$field] = ['nullable', 'array', 'max:'.$maxFiles];
            $documents[$field.'.*'] = [$file];
        }

        return [
            'applicant_type' => ['required', Rule::enum(ApplicantType::class)],
            'name' => ['required', 'string', 'min:2', 'max:200'],
            'ssm_registration_no' => ['nullable', 'required_if:applicant_type,company', 'string', 'max:40', 'regex:/^[A-Z0-9\-\/() ]+$/'],
            'contact_person' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-()]{6,18}$/'],
            'address' => ['required', 'string', 'max:500'],
            'state' => ['required', Rule::enum(MalaysianState::class)],
            'district' => ['required', 'string', 'max:100'],
            'postcode' => ['nullable', 'digits:5'],
            'categories' => ['required', 'array', 'min:1', 'max:14'],
            'categories.*' => ['integer', 'distinct', Rule::exists('partner_categories', 'id')->where('is_active', true)],
            'coverage_areas' => ['required', 'array', 'min:1'],
            'coverage_areas.*' => ['distinct', Rule::enum(MalaysianState::class)],
            'company_profile' => ['nullable', 'string', 'max:5000'],
            'website' => ['nullable', 'url:https,http', 'max:255'],
            ...$documents,
            'terms_consent' => ['accepted'],
            'privacy_consent' => ['accepted'],
            'public_listing_consent' => ['boolean'],
            'marketing_consent' => ['boolean'],
            ...SpamGuard::rules(),
        ];
    }

    /** One submission may not exceed the configured total upload size. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            $totalKb = collect($this->uploadedDocuments())->flatten()->sum(fn (UploadedFile $f) => $f->getSize()) / 1024;

            if ($totalKb > config('inspireone.uploads.partner_max_total_kb')) {
                $validator->errors()->add('supporting_files', __('Your files exceed the :size MB limit for one application. Please upload fewer or smaller files.', [
                    'size' => (int) (config('inspireone.uploads.partner_max_total_kb') / 1024),
                ]));
            }
        }];
    }

    /** @return array<string, list<UploadedFile>> type value => files */
    public function uploadedDocuments(): array
    {
        $documents = [];
        foreach (self::DOCUMENT_FIELDS as $field => $type) {
            $files = array_values(array_filter((array) $this->file($field, []), fn ($f) => $f instanceof UploadedFile));
            if ($files) {
                $documents[$type->value] = $files;
            }
        }

        return $documents;
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'applicant_type' => __('applicant type'),
            'name' => __('full name / company name'),
            'ssm_registration_no' => __('SSM registration number'),
            'contact_person' => __('contact person'),
            'email' => __('email address'),
            'phone' => __('phone number'),
            'address' => __('business address'),
            'state' => __('state'),
            'district' => __('district'),
            'postcode' => __('postcode'),
            'categories' => __('service categories'),
            'coverage_areas' => __('coverage areas'),
            'company_profile' => __('company profile'),
            'website' => __('website'),
            'company_profile_files.*' => __('company profile file'),
            'portfolio_files.*' => __('portfolio file'),
            'rate_card_files.*' => __('rate card file'),
            'supporting_files.*' => __('supporting document'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Please enter a valid phone number, e.g. +60 12-345 6789.'),
            'ssm_registration_no.required_if' => __('Please provide your SSM registration number.'),
            'ssm_registration_no.regex' => __('Please enter the SSM number as shown on your registration certificate.'),
            'categories.required' => __('Please choose at least one service category.'),
            'coverage_areas.required' => __('Please choose at least one coverage area.'),
            'terms_consent.accepted' => __('Please accept the Terms & Conditions to submit your application.'),
            'privacy_consent.accepted' => __('Please agree to the Privacy Policy so we can review your application.'),
        ];
    }

    private function squish(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && trim($value) !== '' ? preg_replace('/\s+/u', ' ', trim($value)) : null;
    }
}
