<?php

namespace Tests\Feature\Public;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Enums\PublishStatus;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\CmsPageSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class, CmsPageSeeder::class]);
    }

    public function test_every_navigation_url_responds(): void
    {
        foreach (['/about-us', '/event-consultancy', '/privacy-policy', '/terms-and-conditions', '/solutions',
            '/solutions/events', '/solutions/entertainment', '/solutions/education', '/solutions/digital-event-solutions',
            '/get-a-proposal', '/contact-us', '/become-a-partner', '/partner-network', '/portfolio', '/events', '/events/past', '/client-login'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_cms_page_renders_with_page_specific_seo(): void
    {
        $this->get('/about-us')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Public/CmsPage')
                ->where('page.title', 'About Mega Inspire')
                ->where('seo.title', 'About Mega Inspire | Mega Inspire'));
    }

    public function test_unpublished_cms_pages_are_not_found(): void
    {
        CmsPage::where('slug', 'event-consultancy')->update(['status' => PublishStatus::Draft]);

        $this->get('/event-consultancy')->assertNotFound();
    }

    public function test_solution_page_lists_division_services_and_service_schema(): void
    {
        $response = $this->get('/solutions/education');

        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Solutions/Show')
            ->where('division.name', 'Education')
            ->has('division.services', 8)
            ->has('others', 3));
        $this->assertStringContainsString('"@type":"Service"', $response->getContent());
    }

    public function test_inactive_or_unknown_divisions_return_404(): void
    {
        BusinessDivision::where('slug', 'entertainment')->update(['is_active' => false]);

        $this->get('/solutions/entertainment')->assertNotFound();
        $this->get('/solutions/does-not-exist')->assertNotFound();
    }

    public function test_interim_pages_are_not_indexed(): void
    {
        $this->get('/client-login')->assertSee('noindex, nofollow', false);
        $this->get('/portfolio')->assertDontSee('noindex', false);
    }
}
