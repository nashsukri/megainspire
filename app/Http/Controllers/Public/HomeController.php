<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Catalogue\Enums\DivisionType;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\HomepageSection;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Core\Support\Seo;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Models\Event;
use App\Modules\Integrations\Bcl\BclLinkService;
use App\Modules\Portfolio\Models\PortfolioProject;
use App\Support\PublicPresenter;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(SettingsRepository $settings): Response
    {
        $sections = HomepageSection::query()->active()->with('translations')->get()
            ->map(fn (HomepageSection $s) => [
                'key' => $s->key,
                'title' => $s->translate('title'),
                'subtitle' => $s->translate('subtitle'),
                'body' => $s->translate('body'),
                'content' => $s->localizedContent(),
            ])->values();

        $divisions = BusinessDivision::query()->active()->ordered()
            ->with(['translations', 'services' => fn ($q) => $q->active()->with('translations')])
            ->get();

        $heroBanner = Banner::query()->live('home_hero')->first();

        return Inertia::render('Public/Home', [
            'sections' => $sections,
            'divisions' => $divisions->filter(fn ($d) => $d->type === DivisionType::Core)->map(fn ($d) => PublicPresenter::division($d, servicesLimit: 5))->values(),
            'digitalDivision' => ($digital = $divisions->firstWhere('slug', 'digital-event-solutions')) ? PublicPresenter::division($digital) : null,
            'projects' => PortfolioProject::query()->displayable()->where('is_featured', true)
                ->with(['translations', 'division.translations'])->withCount('images')
                ->orderBy('sort_order')->latest('event_date')->limit(3)->get()
                ->map(fn ($p) => PublicPresenter::project($p))->values(),
            'events' => Event::query()->upcoming()->with(['translations', 'bclLinks'])->limit(3)->get()
                ->map(fn ($e) => PublicPresenter::event($e))->values(),
            'heroImage' => $heroBanner?->image_path ? PublicPresenter::imageUrl($heroBanner->image_path) : null,
            'heroImageSrcset' => PublicPresenter::srcset($heroBanner?->image_path),
            // Optional portrait crop for phones (smallest variant set, else the upload itself).
            'heroImageMobile' => PublicPresenter::srcset($heroBanner?->mobile_image_path) ?? PublicPresenter::imageUrl($heroBanner?->mobile_image_path),
            'consultationUrl' => app(BclLinkService::class)->globalLink(BclLinkType::Consultation),
            'seo' => Seo::make()
                ->description($settings->get('seo.default_description'))
                ->canonical(LocaleUrl::to('/'))
                ->toArray(),
        ]);
    }
}
