<?php

namespace Tests\Feature\Public;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Portfolio\Models\PortfolioProject;
use Database\Seeders\BusinessDivisionSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortfolioPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, BusinessDivisionSeeder::class]);
    }

    public function test_empty_portfolio_shows_an_honest_empty_state(): void
    {
        PortfolioProject::factory()->draft()->create();

        $this->get('/portfolio')->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Public/Portfolio/Index')->has('projects.data', 0));
    }

    public function test_only_displayable_projects_are_listed_and_filterable_by_division(): void
    {
        $events = BusinessDivision::where('slug', 'events')->first();
        $education = BusinessDivision::where('slug', 'education')->first();

        $a = PortfolioProject::factory()->create(['business_division_id' => $events->id]);
        $b = PortfolioProject::factory()->create(['business_division_id' => $education->id]);
        PortfolioProject::factory()->draft()->create(['business_division_id' => $events->id]);
        PortfolioProject::factory()->create(['summary' => null, 'description' => null]);

        $this->get('/portfolio')->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 2)
            ->has('filters.divisions', 2));

        $this->get('/portfolio?division=education')->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 1)
            ->where('projects.data.0.slug', $b->slug)
            ->where('filters.active', 'education'));

        $this->get('/portfolio?division=unknown')->assertInertia(fn (Assert $page) => $page->has('projects.data', 2));
        $this->assertNotNull($a);
    }

    public function test_portfolio_is_paginated(): void
    {
        PortfolioProject::factory()->count(11)->create();

        $this->get('/portfolio?page=2')->assertInertia(fn (Assert $page) => $page
            ->has('projects.data', 2)
            ->where('projects.current_page', 2)
            ->where('projects.last_page', 2));
    }

    public function test_project_detail_sanitises_description_and_lists_gallery(): void
    {
        $project = PortfolioProject::factory()->create([
            'description' => '<p>Gala <strong>dinner</strong></p><script>alert(1)</script><img src="x" onerror="alert(1)">',
            'client_display_name' => 'Agensi Contoh',
        ]);
        $project->images()->create(['path' => 'portfolio/a.jpg', 'alt_text' => 'Stage', 'sort_order' => 1]);

        $response = $this->get('/portfolio/'.$project->slug);

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/Portfolio/Show')
            ->where('project.client', 'Agensi Contoh')
            ->where('project.description', fn ($html) => str_contains($html, '<strong>dinner</strong>')
                && ! str_contains($html, 'script') && ! str_contains($html, 'onerror'))
            ->has('project.gallery', 1));
        $this->assertStringContainsString('"@type":"CreativeWork"', $response->getContent());
    }

    public function test_draft_or_empty_projects_are_not_found(): void
    {
        $draft = PortfolioProject::factory()->draft()->create();
        $empty = PortfolioProject::factory()->create(['summary' => '', 'description' => '']);

        $this->get('/portfolio/'.$draft->slug)->assertNotFound();
        $this->get('/portfolio/'.$empty->slug)->assertNotFound();
        $this->get('/portfolio/does-not-exist')->assertNotFound();
    }
}
