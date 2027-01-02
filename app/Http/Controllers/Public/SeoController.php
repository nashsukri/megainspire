<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** sitemap.xml (every public page in English and Bahasa Melayu, with hreflang) and robots.txt. */
class SeoController extends Controller
{
    public const CACHE_KEY = 'seo.sitemap.body';

    /** Indexable pages that exist independently of content records. */
    public const STATIC_PATHS = [
        '/', '/about-us', '/solutions', '/event-consultancy', '/portfolio', '/events', '/events/past', '/media-centre',
        '/partner-network', '/get-a-proposal', '/contact-us', '/become-a-partner', '/privacy-policy', '/terms-and-conditions',
    ];

    public function sitemap(): Response
    {
        $xml = Cache::remember(self::CACHE_KEY, now()->addHour(), fn () => view('seo.sitemap', [
            'entries' => $this->entries(),
            'locales' => LocaleUrl::locales(),
        ])->render());

        // Added here, not in the view: servers with PHP's short_open_tag switched on read "<?" in a view as PHP.
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".$xml;

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *'];

        if (! app()->isProduction()) {
            // Staging and local copies must never be indexed.
            $lines[] = 'Disallow: /';
        } else {
            foreach (['/admin', '/get-a-proposal/thank-you', '/become-a-partner/thank-you', '/client-login'] as $path) {
                $lines[] = 'Disallow: '.$path;
                $lines[] = 'Disallow: '.LocaleUrl::path($path, 'ms');
            }
            $lines[] = '';
            $lines[] = 'Sitemap: '.url('/sitemap.xml');
        }

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** @return list<array{path: string, lastmod: ?Carbon}> */
    protected function entries(): array
    {
        $entries = array_map(fn (string $path) => ['path' => $path, 'lastmod' => null], self::STATIC_PATHS);

        $add = function (iterable $records, callable $path) use (&$entries): void {
            foreach ($records as $record) {
                $entries[] = ['path' => $path($record), 'lastmod' => $record->updated_at];
            }
        };

        $add(BusinessDivision::query()->active()->ordered()->get(['slug', 'updated_at']), fn ($d) => '/solutions/'.$d->slug);
        $add(CmsPage::query()->published()->whereNotIn('slug', CmsPage::ROUTED_SLUGS)->get(['slug', 'updated_at']), fn ($p) => '/pages/'.$p->slug);
        $add(PortfolioProject::query()->displayable()->get(['slug', 'updated_at']), fn ($p) => '/portfolio/'.$p->slug);
        $add(MediaPost::query()->published()->latestFirst()->get(['slug', 'updated_at']), fn ($m) => '/media-centre/'.$m->slug);
        $add(Event::query()->published()->orderByDesc('starts_at')->get(['slug', 'updated_at']), fn ($e) => '/events/'.$e->slug);

        return $entries;
    }
}
