<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StorePartnerApplicationRequest;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Core\Support\Seo;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Partners\Actions\SubmitPartnerApplication;
use App\Modules\Partners\Enums\ApplicantType;
use App\Modules\Partners\Models\PartnerCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Become a Partner" — public partner registration (no account required). */
class PartnerApplicationController extends Controller
{
    public function create(): Response
    {
        $options = fn (array $options) => collect($options)->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values();

        return Inertia::render('Public/Partner/Create', [
            'categories' => PartnerCategory::query()->active()->orderBy('sort_order')->with('translations')->get()
                ->map(fn (PartnerCategory $c) => ['id' => $c->id, 'name' => $c->translate('name'), 'description' => $c->translate('description')]),
            'applicantTypes' => $options(ApplicantType::options()),
            'states' => $options(MalaysianState::options()),
            'formToken' => SpamGuard::token(),
            'maxUploadMb' => (int) (config('inspireone.uploads.max_kb') / 1024),
            'maxTotalMb' => (int) (config('inspireone.uploads.partner_max_total_kb') / 1024),
            'maxFiles' => (int) config('inspireone.uploads.partner_max_files'),
            'allowedTypes' => config('inspireone.uploads.mimes'),
            'seo' => Seo::make()
                ->title(__('Become a Partner'))
                ->description(__('Join the Mega Inspire partner network: event vendors, suppliers, production companies, venues, talents, trainers and event crew across Malaysia.'))
                ->toArray(),
        ]);
    }

    public function store(StorePartnerApplicationRequest $request, SubmitPartnerApplication $submit): RedirectResponse
    {
        $partner = $submit->handle($request->safe()->except(array_keys(StorePartnerApplicationRequest::DOCUMENT_FIELDS)), $request->uploadedDocuments(), $request);

        return redirect(LocaleUrl::route('partners.thank-you'))->with('partner_reference', $partner->reference_no);
    }

    public function thankYou(Request $request): Response|RedirectResponse
    {
        $reference = $request->session()->get('partner_reference');

        if (! $reference) {
            return redirect(LocaleUrl::route('partners.create'));
        }

        return Inertia::render('Public/Partner/ThankYou', [
            'reference' => $reference,
            'seo' => Seo::make()->title(__('Thank you'))->noindex()->toArray(),
        ]);
    }
}
