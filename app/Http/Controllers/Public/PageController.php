<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Core\Support\RichText;
use App\Modules\Core\Support\Seo;
use App\Support\PublicPresenter;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

/** Renders published CMS pages (About Us, Event Consultancy, Privacy Policy, Terms). */
class PageController extends Controller
{
    public function show(string $slug): Response|RedirectResponse
    {
        $page = CmsPage::query()->published()->where('slug', $slug)->with('translations')->firstOrFail();

        // Routed pages have their own URL; don't serve duplicates under /pages/.
        if (request()->routeIs('pages.show') && in_array($slug, CmsPage::ROUTED_SLUGS, true)) {
            return redirect(LocaleUrl::to('/'.$slug), 301);
        }

        return Inertia::render('Public/CmsPage', [
            'page' => [
                'slug' => $page->slug,
                'title' => $page->translate('title'),
                'excerpt' => $page->translate('excerpt'),
                // Staff-authored HTML, sanitised again on output (defence in depth).
                'body' => RichText::sanitize($page->translate('body')),
                'template' => $page->template,
                'updated_at' => $page->updated_at?->translatedFormat('j F Y'),
                'image' => PublicPresenter::imageUrl($page->og_image_path),
            ],
            'seo' => Seo::make()
                ->title($page->translate('seo_title') ?: $page->translate('title'))
                ->description($page->translate('seo_description') ?: $page->translate('excerpt'))
                ->image($page->og_image_path)
                ->toArray(),
        ]);
    }
}
