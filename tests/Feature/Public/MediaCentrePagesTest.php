<?php

namespace Tests\Feature\Public;

use App\Modules\Cms\Models\MediaPost;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MediaCentrePagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_empty_media_centre_shows_an_honest_empty_state(): void
    {
        MediaPost::factory()->draft()->create();

        $this->get('/media-centre')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/Media/Index')
                ->has('posts.data', 0)
                ->where('filters.types', []));
    }

    public function test_only_published_posts_are_listed_newest_first(): void
    {
        $old = MediaPost::factory()->create(['published_at' => now()->subMonth()]);
        $new = MediaPost::factory()->create(['published_at' => now()->subHour()]);
        MediaPost::factory()->draft()->create();
        MediaPost::factory()->create(['published_at' => now()->addDay()]); // scheduled
        MediaPost::factory()->create()->delete();

        $this->get('/media-centre')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 2)
            ->where('posts.data.0.slug', $new->slug)
            ->where('posts.data.1.slug', $old->slug)
            ->where('posts.data.0.href', '/media-centre/'.$new->slug)
            ->missing('posts.data.0.body')
            ->missing('posts.data.0.author_id'));
    }

    public function test_posts_can_be_filtered_by_type_and_unknown_types_are_ignored(): void
    {
        MediaPost::factory()->create(['type' => 'news']);
        $video = MediaPost::factory()->create(['type' => 'video', 'video_url' => 'https://www.youtube.com/watch?v=abc']);
        MediaPost::factory()->draft()->create(['type' => 'gallery']);

        $this->get('/media-centre')->assertInertia(fn (Assert $page) => $page->where('filters.types', ['news', 'video']));

        $this->get('/media-centre?type=video')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 1)
            ->where('posts.data.0.slug', $video->slug)
            ->where('posts.data.0.has_video', true)
            ->where('filters.active', 'video'));

        $this->get('/media-centre?type=gallery')->assertInertia(fn (Assert $page) => $page->has('posts.data', 2)->where('filters.active', null));
        $this->get('/media-centre?type[]=x')->assertOk();
    }

    public function test_media_centre_is_paginated(): void
    {
        MediaPost::factory()->count(11)->create();

        $this->get('/media-centre?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('posts.data', 2)
            ->where('posts.last_page', 2));
    }

    public function test_detail_sanitises_body_links_video_and_adds_article_schema(): void
    {
        $post = MediaPost::factory()->create([
            'type' => 'video',
            'body' => '<p>Launch <strong>day</strong></p><script>alert(1)</script><img src="x" onerror="alert(1)">',
            'video_url' => 'https://www.youtube.com/watch?v=abc',
            'seo_title' => 'Launch day recap',
        ]);
        $other = MediaPost::factory()->create();

        $response = $this->get('/media-centre/'.$post->slug);

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/Media/Show')
            ->where('post.video_url', 'https://www.youtube.com/watch?v=abc')
            ->where('post.body', fn ($html) => str_contains($html, '<strong>day</strong>')
                && ! str_contains($html, 'script') && ! str_contains($html, 'onerror'))
            ->has('related', 1)
            ->where('related.0.slug', $other->slug));

        $html = $response->getContent();
        $this->assertStringContainsString('"@type":"NewsArticle"', $html);
        $this->assertStringContainsString('Launch day recap | Mega Inspire</title>', $html);
        $this->assertStringNotContainsString('youtube.com/embed', $html);
    }

    public function test_unpublished_or_missing_posts_return_404(): void
    {
        $draft = MediaPost::factory()->draft()->create();
        $scheduled = MediaPost::factory()->create(['published_at' => now()->addDay()]);

        $this->get('/media-centre/'.$draft->slug)->assertNotFound();
        $this->get('/media-centre/'.$scheduled->slug)->assertNotFound();
        $this->get('/media-centre/does-not-exist')->assertNotFound();
    }

    public function test_bahasa_melayu_pages_use_translations(): void
    {
        $post = MediaPost::factory()->create(['title' => 'Company news']);
        $post->setTranslation('title', 'ms', 'Berita syarikat');

        $this->get('/ms/media-centre')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('posts.data.0.title', 'Berita syarikat'))
            ->assertSee('Pusat Media');

        $this->get('/ms/media-centre/'.$post->slug)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('post.title', 'Berita syarikat'));
    }

    public function test_published_posts_are_in_the_sitemap_and_refresh_it(): void
    {
        $this->get('/sitemap.xml')->assertOk()->assertSee('/media-centre</loc>', false);

        $post = MediaPost::factory()->create();
        $draft = MediaPost::factory()->draft()->create();

        $this->assertFalse(Cache::has('seo.sitemap'));
        $this->get('/sitemap.xml')
            ->assertSee('/media-centre/'.$post->slug.'</loc>', false)
            ->assertSee('/ms/media-centre/'.$post->slug.'</loc>', false)
            ->assertDontSee($draft->slug);
    }
}
