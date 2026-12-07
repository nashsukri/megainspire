<?php

namespace Tests\Feature\Public;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Models\PartnerCategory;
use Database\Seeders\PartnerCategorySeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PartnerNetworkPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([SettingsSeeder::class, PartnerCategorySeeder::class]);
    }

    public function test_only_approved_consenting_listed_partners_are_shown_without_contact_details(): void
    {
        $av = PartnerCategory::where('slug', 'audio-visual-provider')->first();

        $listed = Partner::factory()->approved()->create(['name' => 'Listed AV', 'email' => 'secret@listed.example', 'phone' => '+60 12-000 1111']);
        $listed->categories()->attach($av);
        Partner::factory()->approved(listed: false)->create(['name' => 'No Consent']);
        Partner::factory()->create(['name' => 'Pending', 'public_listing_consent' => true, 'is_publicly_listed' => true]);
        Partner::factory()->approved()->create(['name' => 'Suspended', 'status' => PartnerStatus::Suspended]);

        $response = $this->get('/partner-network');

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/PartnerNetwork')
            ->has('categories', 14)
            ->where('hasListedPartners', true)
            ->has('partners.data', 1)
            ->where('partners.data.0.name', 'Listed AV')
            ->where('partners.data.0.categories', ['Audio Visual Provider'])
            ->missing('partners.data.0.email')
            ->missing('partners.data.0.phone'));

        $html = $response->getContent();
        foreach (['secret@listed.example', '+60 12-000 1111', 'No Consent', 'Pending', 'Suspended'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $html);
        }
    }

    public function test_partners_can_be_filtered_by_category_and_coverage(): void
    {
        $av = PartnerCategory::where('slug', 'audio-visual-provider')->first();
        $catering = PartnerCategory::where('slug', 'catering-provider')->first();

        Partner::factory()->approved()->create(['name' => 'AV Selangor', 'coverage_areas' => ['selangor']])->categories()->attach($av);
        Partner::factory()->approved()->create(['name' => 'Catering Sabah', 'coverage_areas' => ['sabah']])->categories()->attach($catering);
        Partner::factory()->approved()->create(['name' => 'Everywhere', 'coverage_areas' => array_map(fn ($s) => $s->value, MalaysianState::cases())])->categories()->attach($catering);

        $this->get('/partner-network?category=catering-provider')->assertInertia(fn (Assert $page) => $page->has('partners.data', 2));
        $this->get('/partner-network?state=sabah')->assertInertia(fn (Assert $page) => $page->has('partners.data', 2));
        $this->get('/partner-network?category=audio-visual-provider&state=sabah')->assertInertia(fn (Assert $page) => $page->has('partners.data', 0));
        $this->get('/partner-network?category=catering-provider&state=johor')->assertInertia(fn (Assert $page) => $page
            ->has('partners.data', 1)
            ->where('partners.data.0.coverage', ['Nationwide']));
    }

    public function test_directory_is_hidden_when_no_partner_is_listed(): void
    {
        Partner::factory()->create();

        $this->get('/partner-network')->assertInertia(fn (Assert $page) => $page->where('hasListedPartners', false)->has('partners.data', 0));
    }
}
