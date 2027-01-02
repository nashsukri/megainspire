<?php

namespace Tests\Feature\Public;

use App\Http\Controllers\Public\SeoController;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioProject;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, CmsPageSeeder::class, HomepageSectionSeeder::class]);
    }

    public function test_every_public_page_has_a_bahasa_melayu_address(): void
    {
        foreach (SeoController::STATIC_PATHS as $path) {
            $this->get($path)->assertOk();
            $this->get('/ms'.($path === '/' ? '' : $path))->assertOk();
        }
        $this->get('/ms/solutions/events')->assertOk();
    }

    public function test_pages_declare_canonical_and_hreflang_alternates(): void
    {
        $html = $this->get('/ms/portfolio')->getContent();

        $this->assertStringContainsString('<html lang="ms">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/ms/portfolio').'">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.url('/portfolio').'">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="ms" href="'.url('/ms/portfolio').'">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="'.url('/portfolio').'">', $html);
        $this->assertStringContainsString('content="ms_MY"', $html);
    }

    public function test_noindex_pages_have_no_alternates(): void
    {
        $html = $this->get('/client-login')->getContent();

        $this->assertStringContainsString('noindex', $html);
        $this->assertStringNotContainsString('hreflang', $html);
    }

    public function test_sitemap_lists_published_content_in_both_languages(): void
    {
        $project = PortfolioProject::factory()->create(['status' => PublishStatus::Published, 'published_at' => now()->subDay(), 'summary' => 'Real project']);
        $draft = PortfolioProject::factory()->create(['status' => PublishStatus::Draft]);
        $event = Event::factory()->create();
        CmsPage::create(['slug' => 'careers', 'title' => 'Careers', 'template' => 'default', 'status' => PublishStatus::Published]);

        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = $response->getContent();

        $this->assertNotFalse(simplexml_load_string($xml));
        foreach (['/', '/ms', '/about-us', '/ms/about-us', '/solutions/events', '/ms/solutions/events', '/portfolio/'.$project->slug,
            '/ms/portfolio/'.$project->slug, '/events/'.$event->slug, '/pages/careers', '/ms/pages/careers'] as $path) {
            $this->assertStringContainsString('<loc>'.url($path).'</loc>', $xml, $path);
        }
        $this->assertStringNotContainsString($draft->slug, $xml);
        $this->assertStringNotContainsString('/pages/about-us', $xml);
        $this->assertStringContainsString('hreflang="x-default"', $xml);
    }

    public function test_sitemap_cache_is_refreshed_when_content_changes(): void
    {
        $this->get('/sitemap.xml');
        $this->assertTrue(Cache::has(SeoController::CACHE_KEY));

        Event::factory()->create(['slug' => 'brand-new-event']);

        $this->assertFalse(Cache::has(SeoController::CACHE_KEY));
        $this->assertStringContainsString('brand-new-event', $this->get('/sitemap.xml')->getContent());
    }

    public function test_robots_blocks_everything_outside_production(): void
    {
        $this->get('/robots.txt')->assertOk()->assertSee('Disallow: /', false)->assertDontSee('Sitemap:', false);
    }

    public function test_robots_in_production_blocks_admin_and_links_the_sitemap(): void
    {
        $this->app['env'] = 'production';

        $body = $this->get('/robots.txt')->getContent();

        $this->assertStringContainsString("Disallow: /admin\n", $body);
        $this->assertStringContainsString("Disallow: /ms/get-a-proposal/thank-you\n", $body);
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $body);
        $this->assertStringNotContainsString("Disallow: /\n", $body);
    }

    /** cPanel servers often switch short_open_tag on; PHP then runs "<?xml" in a view as code. */
    public function test_views_work_when_php_short_tags_are_on(): void
    {
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertDoesNotMatchRegularExpression('/<\?(?!php|=)/', $view->getContents(), $view->getRelativePathname());
        }

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $this->get('/sitemap.xml')->assertOk()->getContent());
    }
}
