<?php

namespace Tests\Feature\Public;

use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class EventPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_upcoming_and_past_listings_are_separated(): void
    {
        $soon = Event::factory()->create(['starts_at' => now()->addWeek()]);
        $later = Event::factory()->create(['starts_at' => now()->addMonths(2)]);
        $past = Event::factory()->past()->create();
        Event::factory()->draft()->create();

        $this->get('/events')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/Events/Index')
            ->where('past', false)
            ->where('hasPast', true)
            ->has('events.data', 2)
            ->where('events.data.0.slug', $soon->slug)
            ->where('events.data.1.slug', $later->slug));

        $this->get('/events/past')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('past', true)
            ->has('events.data', 1)
            ->where('events.data.0.slug', $past->slug));
    }

    public function test_event_detail_offers_bcl_links_and_event_schema_while_registration_is_open(): void
    {
        $event = Event::factory()->create();
        $event->bclLinks()->create(['link_type' => BclLinkType::ParticipantAccess, 'url' => 'https://main.bcl.my/access/x']);
        $event->bclLinks()->create(['link_type' => BclLinkType::Payment, 'url' => 'https://evil.example/pay']);

        $response = $this->get('/events/'.$event->slug);

        $response->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('Public/Events/Show')
            ->where('event.is_past', false)
            ->where('event.registration_url', $event->bcl_event_url)
            ->has('event.bcl_actions', 2)
            ->where('event.bcl_actions.0.type', 'registration')
            ->where('event.bcl_actions.1.type', 'participant_access'));

        $html = $response->getContent();
        $this->assertStringContainsString('"@type":"Event"', $html);
        $this->assertStringContainsString('"startDate":"'.$event->starts_at->toIso8601String().'"', $html);
        $this->assertStringNotContainsString('evil.example', $html, 'Non-BCL hosts must never be linked.');
    }

    public function test_closed_registration_hides_sale_links_but_keeps_certificates(): void
    {
        $event = Event::factory()->past()->create(['registration_status' => RegistrationStatus::Closed]);
        $event->bclLinks()->create(['link_type' => BclLinkType::Certificate, 'url' => 'https://main.bcl.my/cert/x']);

        $this->get('/events/'.$event->slug)->assertInertia(fn (Assert $page) => $page
            ->where('event.is_past', true)
            ->where('event.registration_url', null)
            ->has('event.bcl_actions', 1)
            ->where('event.bcl_actions.0.type', 'certificate'));
    }

    public function test_draft_events_are_not_found(): void
    {
        $this->get('/events/'.Event::factory()->draft()->create()->slug)->assertNotFound();
        $this->get('/events/nope')->assertNotFound();
    }

    public function test_empty_listings_render(): void
    {
        $this->get('/events')->assertInertia(fn (Assert $page) => $page->has('events.data', 0)->where('hasPast', false));
    }
}
