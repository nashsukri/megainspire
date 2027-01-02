<?php

namespace Tests\Feature\Public;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\HomepageSection;
use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioProject;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\HomepageSectionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HomepageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, HomepageSectionSeeder::class, CmsPageSeeder::class]);
    }

    public function test_homepage_renders_all_cms_sections_in_order(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/Home')
                ->has('sections', 10)
                ->where('sections.0.key', 'hero')
                ->where('sections.0.content.headline_lines', ['Creating Experiences.', 'Inspiring People.', 'Delivering Impact.'])
                ->where('sections.9.key', 'final_cta')
                ->has('divisions', 3)
                ->where('divisions.0.slug', 'events')
                ->where('digitalDivision.slug', 'digital-event-solutions'));
    }

    public function test_hero_slides_put_live_banners_first_and_stop_at_five(): void
    {
        BusinessDivision::query()->each(fn ($d) => $d->update(['image_path' => 'divisions/'.$d->slug.'.jpg']));
        Banner::create(['placement' => 'home_hero', 'title' => 'Gala season', 'image_path' => 'banners/gala.jpg', 'cta_label' => 'See dates', 'cta_url' => '/events', 'sort_order' => 2]);
        Banner::create(['placement' => 'home_hero', 'title' => 'Year-end', 'image_path' => 'banners/year-end.jpg', 'sort_order' => 1]);
        Banner::create(['placement' => 'home_hero', 'title' => 'Hidden', 'image_path' => 'banners/off.jpg', 'is_active' => false]);
        Banner::create(['placement' => 'home_hero', 'title' => 'No picture']);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('heroSlides', 5)
            ->where('heroSlides.0.title', 'Year-end')
            ->where('heroSlides.1.title', 'Gala season')
            ->where('heroSlides.1.href', '/events')
            ->where('heroSlides.1.cta_label', 'See dates')
            ->where('heroSlides.2.key', 'division-events')
            ->where('heroSlides.4.key', 'division-education'));
    }

    public function test_hero_slides_follow_the_divisions_without_banners(): void
    {
        BusinessDivision::query()->each(fn ($d) => $d->update(['image_path' => 'divisions/'.$d->slug.'.jpg']));

        $this->get('/ms')->assertInertia(fn (Assert $page) => $page
            ->where('heroSlides.0.key', 'division-events')
            ->where('heroSlides.0.title', 'Acara')
            ->where('heroSlides.0.href', '/solutions/events')
            ->where('heroSlides.3.key', 'division-digital-event-solutions')
            ->where('heroSlides', fn ($slides) => count($slides) <= 5 && collect($slides)->every(fn ($s) => filled($s['image']))));
    }

    public function test_disabled_sections_are_not_sent(): void
    {
        HomepageSection::where('key', 'why_choose')->update(['is_active' => false]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page->has('sections', 9));
    }

    public function test_seo_metadata_and_structured_data_are_server_rendered(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<title inertia>Mega Inspire — Your Integrated Event Solutions Partner</title>', $html);
        $this->assertStringContainsString('name="description"', $html);
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
        $this->assertStringContainsString('property="og:title"', $html);
        $this->assertStringContainsString('"@type":"Organization"', $html);
        $this->assertStringContainsString('"name":"Mega Inspire Enterprise"', $html);
    }

    public function test_only_published_featured_projects_with_content_are_shown(): void
    {
        PortfolioProject::factory()->draft()->create();
        PortfolioProject::factory()->create(['summary' => null, 'description' => null]);
        PortfolioProject::factory()->create(['is_featured' => false]);
        $shown = PortfolioProject::factory()->create();

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('projects', 1)
            ->where('projects.0.slug', $shown->slug));
    }

    public function test_upcoming_events_link_register_now_to_the_bcl_url(): void
    {
        Event::factory()->past()->create();
        Event::factory()->draft()->create();
        $event = Event::factory()->create(['bcl_event_url' => 'https://main.bcl.my/demo-event']);
        Event::factory()->create(['bcl_event_url' => 'https://phishing.example.com/', 'starts_at' => now()->addYear()]);

        $this->get('/')->assertInertia(fn (Assert $page) => $page
            ->has('events', 2)
            ->where('events.0.slug', $event->slug)
            ->where('events.0.registration_url', 'https://main.bcl.my/demo-event')
            ->where('events.1.registration_url', null));
    }

    public function test_shared_props_expose_only_public_settings(): void
    {
        app(SettingsRepository::class)->set('contact.notification_email', 'internal@example.test');
        app(SettingsRepository::class)->set('contact.whatsapp', '+60 12-345 6789');

        $response = $this->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('contact.whatsapp_url', fn ($url) => str_starts_with($url, 'https://wa.me/60123456789'))
            ->missing('contact.notification_email')
            ->has('navigation.solutions', 4));
        $this->assertStringNotContainsString('internal@example.test', $response->getContent());
    }

    public function test_bahasa_melayu_homepage_lives_at_ms(): void
    {
        $this->get('/ms')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('app.locale', 'ms')
            ->where('app.locale_prefix', '/ms')
            ->where('app.alternates.en', url('/'))
            ->where('sections.0.subtitle', 'Rakan strategik anda dalam Acara, Hiburan & Pendidikan.')
            ->where('divisions.0.name', 'Acara')
            ->where('translations.Get a Proposal', 'Dapatkan Cadangan'));
    }

    public function test_unsupported_locale_prefix_is_not_found(): void
    {
        $this->get('/fr')->assertNotFound();
        $this->get('/fr/about-us')->assertNotFound();
    }

    public function test_english_is_served_at_the_root_regardless_of_session(): void
    {
        $this->withSession(['locale' => 'ms'])->get('/')
            ->assertInertia(fn (Assert $page) => $page->where('app.locale', 'en')->where('app.locale_prefix', ''));
    }

    public function test_content_security_policy_is_skipped_for_the_vite_dev_server_only_in_local(): void
    {
        $hot = tempnam(sys_get_temp_dir(), 'vite-hot');
        file_put_contents($hot, 'http://localhost:5173');
        Vite::useHotFile($hot);

        try {
            // Tests (and any server) keep the policy even while a hot file exists…
            $this->get('/')->assertOk()->assertHeader('Content-Security-Policy');

            // …only local development drops it so hot reloading works.
            $this->app['env'] = 'local';
            $this->get('/')->assertOk()->assertHeaderMissing('Content-Security-Policy');
        } finally {
            $this->app['env'] = 'testing';
            unlink($hot);
        }
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get('/')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $csp = $this->get('/ms')->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("script-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringNotContainsString('unsafe-eval', $csp);

        // InspireONE (Livewire/Alpine) keeps the baseline headers only.
        $admin = $this->get('/admin/login')->assertOk()->assertHeader('X-Frame-Options')->headers->get('Content-Security-Policy');
        // InspireONE needs inline scripts, but nothing from another site.
        $this->assertStringContainsString("script-src 'self' 'unsafe-inline' 'unsafe-eval';", $admin);
        $this->assertStringContainsString("form-action 'self'", $admin);
        $this->assertStringNotContainsString('http', str_replace('upgrade-insecure-requests', '', $admin));
        $this->assertStringNotContainsString('unsafe-eval', $csp);
    }

    public function test_missing_pages_show_a_branded_page_in_the_visitor_language(): void
    {
        $this->get('/does-not-exist')->assertNotFound()->assertSee('Page not found')->assertSee('Back to Home');
        $this->get('/ms/tiada-halaman')->assertNotFound()->assertSee('Halaman tidak ditemui')->assertSee('href="'.url('/ms').'"', false);
        $this->get('/portfolio/unknown-project')->assertNotFound()->assertSee('Page not found');
    }
}
