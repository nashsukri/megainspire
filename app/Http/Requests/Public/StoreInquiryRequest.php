<?php

namespace App\Http\Requests\Public;

use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Crm\Enums\BudgetRange;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

/** Server-side validation for the public "Get a Proposal" inquiry form. */
class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'full_name' => $this->squish('full_name'),
            'company_name' => $this->squish('company_name'),
            'email' => strtolower((string) $this->squish('email')) ?: null,
            'phone' => $this->squish('phone'),
            'event_name' => $this->squish('event_name'),
            'proposed_location' => $this->squish('proposed_location'),
            'includes_digital_solutions' => $this->boolean('includes_digital_solutions'),
            'marketing_consent' => $this->boolean('marketing_consent'),
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'company_name' => ['nullable', 'string', 'max:200'],
            'email' => ['required', 'string', 'email:rfc', 'max:190'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9\s\-()]{6,18}$/'],
            'business_division' => ['required', 'string', Rule::exists('business_divisions', 'slug')
                ->where('type', DivisionType::Core->value)->where('is_active', true)],
            'service_id' => ['nullable', 'integer', Rule::exists('services', 'id')
                ->where('is_active', true)->where('is_inquiry_selectable', true)],
            'includes_digital_solutions' => ['boolean'],
            'event_name' => ['nullable', 'string', 'max:200'],
            'proposed_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+5 years'],
            'proposed_location' => ['nullable', 'string', 'max:200'],
            'estimated_participants' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'budget_range' => ['nullable', Rule::enum(BudgetRange::class)],
            'additional_requirements' => ['nullable', 'string', 'max:5000'],
            'attachment' => ['nullable', File::types(config('inspireone.uploads.mimes'))->max(config('inspireone.uploads.max_kb'))],
            'privacy_consent' => ['accepted'],
            'marketing_consent' => ['boolean'],
            ...SpamGuard::rules(),
        ];
    }

    /** The chosen service must belong to the chosen division or to Digital Event Solutions. */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if (! $this->filled('service_id') || $validator->errors()->hasAny(['service_id', 'business_division'])) {
                return;
            }

            $service = Service::query()->with('division')->find($this->integer('service_id'));
            $allowed = [$this->input('business_division'), 'digital-event-solutions'];

            if (! $service || ! in_array($service->division?->slug, $allowed, true)) {
                $validator->errors()->add('service_id', __('Please choose a service from the selected division or Digital Event Solutions.'));
            }
        }];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'full_name' => __('full name'),
            'company_name' => __('company / organisation'),
            'email' => __('email address'),
            'phone' => __('phone number'),
            'business_division' => __('business division'),
            'service_id' => __('service required'),
            'event_name' => __('event / programme name'),
            'proposed_date' => __('proposed event date'),
            'proposed_location' => __('proposed location'),
            'estimated_participants' => __('estimated participants'),
            'budget_range' => __('estimated budget'),
            'additional_requirements' => __('additional requirements'),
            'attachment' => __('file attachment'),
            'privacy_consent' => __('privacy policy consent'),
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'phone.regex' => __('Please enter a valid phone number, e.g. +60 12-345 6789.'),
            'privacy_consent.accepted' => __('Please agree to the Privacy Policy so we can process your inquiry.'),
        ];
    }

    public function division(): BusinessDivision
    {
        return BusinessDivision::query()->where('slug', $this->validated('business_division'))->firstOrFail();
    }

    private function squish(string $key): ?string
    {
        $value = $this->input($key);

        return is_string($value) && trim($value) !== '' ? preg_replace('/\s+/u', ' ', trim($value)) : null;
    }
}
