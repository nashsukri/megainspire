<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Support\Seo;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use App\Support\PublicPresenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Partner Network: the categories we work with, plus partners who are Approved, consented to
 * public listing and were listed by a reviewer. Only names, categories and coverage are shown.
 */
class PartnerNetworkController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $categories = PartnerCategory::query()->active()->with('translations')->get();
        $category = $categories->firstWhere('slug', $request->query('category'));
        $state = MalaysianState::tryFrom((string) $request->query('state'));

        $partners = Partner::query()->publiclyVisible()
            ->when($category, fn ($q) => $q->whereHas('categories', fn ($c) => $c->whereKey($category->id)))
            ->when($state, fn (Builder $q) => $q->whereJsonContains('coverage_areas', $state->value))
            ->with(['categories' => fn ($q) => $q->orderBy('sort_order')->with('translations')])
            ->orderBy('name')
            ->paginate(12)->withQueryString()
            ->through(fn (Partner $p) => PublicPresenter::partner($p));

        return Inertia::render('Public/PartnerNetwork', [
            'categories' => $categories->map(fn ($c) => [
                'slug' => $c->slug,
                'name' => $c->translate('name'),
                'description' => $c->translate('description'),
            ])->values(),
            'states' => collect(MalaysianState::options())->map(fn ($label, $value) => ['value' => $value, 'label' => $label])->values(),
            'partners' => $partners,
            'hasListedPartners' => $partners->total() > 0 || Partner::query()->publiclyVisible()->exists(),
            'filters' => ['category' => $category?->slug, 'state' => $state?->value],
            'seo' => Seo::make()
                ->title(__('Partner Network'))
                ->description(__('Mega Inspire works with vendors, suppliers, production companies, venues, talents, trainers and event crew across Malaysia.'))
                ->toArray(),
        ]);
    }
}
