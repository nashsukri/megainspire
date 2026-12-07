<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreInquiryRequest;
use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Core\Support\Seo;
use App\Modules\Core\Support\SpamGuard;
use App\Modules\Crm\Actions\SubmitInquiry;
use App\Modules\Crm\Enums\BudgetRange;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Integrations\Bcl\BclLinkService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "Get a Proposal" — public inquiry form (no account required). */
class InquiryController extends Controller
{
    public function create(Request $request, BclLinkService $bcl): Response
    {
        $divisions = BusinessDivision::query()->active()->ordered()
            ->with(['translations', 'services' => fn ($q) => $q->active()->where('is_inquiry_selectable', true)->with('translations')])
            ->get();

        $mapServices = fn (BusinessDivision $d) => $d->services->map(fn ($s) => ['id' => $s->id, 'name' => $s->translate('name')])->values();

        $core = $divisions->filter(fn ($d) => $d->type === DivisionType::Core);
        $digital = $divisions->firstWhere('slug', 'digital-event-solutions');

        $preselect = $core->firstWhere('slug', $request->query('division'))?->slug;

        return Inertia::render('Public/Inquiry/Create', [
            'divisions' => $core->map(fn ($d) => [
                'slug' => $d->slug,
                'name' => $d->translate('name'),
                'icon' => $d->icon,
                'services' => $mapServices($d),
            ])->values(),
            'digitalServices' => $digital ? $mapServices($digital) : [],
            'budgetRanges' => collect(BudgetRange::options())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'defaults' => [
                'business_division' => $preselect,
                'is_consultation' => $request->query('type') === 'consultation',
            ],
            'consultationUrl' => $bcl->globalLink(BclLinkType::Consultation),
            'formToken' => SpamGuard::token(),
            'maxUploadMb' => (int) (config('inspireone.uploads.max_kb') / 1024),
            'allowedTypes' => config('inspireone.uploads.mimes'),
            'seo' => Seo::make()
                ->title(__('Get a Proposal'))
                ->description(__('Tell us about your event, entertainment or education programme and receive a tailored proposal from Mega Inspire.'))
                ->toArray(),
        ]);
    }

    public function store(StoreInquiryRequest $request, SubmitInquiry $submit): RedirectResponse
    {
        $inquiry = $submit->handle($request->validated(), $request->division(), $request);

        // The reference is passed via the session (not the URL) so no identifiers leak into logs or history.
        return redirect(LocaleUrl::route('inquiry.thank-you'))->with('inquiry_reference', $inquiry->reference_no);
    }

    public function thankYou(Request $request): Response|RedirectResponse
    {
        $reference = $request->session()->get('inquiry_reference');

        if (! $reference) {
            return redirect(LocaleUrl::route('inquiry.create'));
        }

        return Inertia::render('Public/Inquiry/ThankYou', [
            'reference' => $reference,
            'seo' => Seo::make()->title(__('Thank you'))->noindex()->toArray(),
        ]);
    }
}
