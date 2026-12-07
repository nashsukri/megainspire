<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Modules\Core\Support\LocaleUrl;
use App\Modules\Core\Support\Seo;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use App\Support\PublicPresenter;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Upcoming and past events. Registration, tickets and payment happen on BCL.my (external links only).
 */
class EventController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->listing($request, past: false);
    }

    public function past(Request $request): Response
    {
        return $this->listing($request, past: true);
    }

    public function show(string $slug): Response
    {
        $event = Event::query()->published()->where('slug', $slug)
            ->with(['translations', 'division.translations', 'bclLinks'])->firstOrFail();

        $data = PublicPresenter::eventDetail($event);

        $more = Event::query()->upcoming()->whereKeyNot($event->id)->with(['translations', 'bclLinks'])->limit(3)->get();

        return Inertia::render('Public/Events/Show', [
            'event' => $data,
            'more' => $more->map(fn ($e) => PublicPresenter::event($e))->values(),
            'seo' => Seo::make()
                ->title($event->seo_title ?: $data['title'])
                ->description($event->seo_description ?: ($data['summary'] ?: $data['description']))
                ->image($event->banner_path)
                ->schema($this->eventSchema($event, $data))
                ->toArray(),
        ]);
    }

    private function listing(Request $request, bool $past): Response
    {
        $events = Event::query()->{$past ? 'past' : 'upcoming'}()
            ->with(['translations', 'bclLinks'])
            ->paginate(10)->withQueryString()
            ->through(fn (Event $e) => PublicPresenter::event($e));

        return Inertia::render('Public/Events/Index', [
            'events' => $events,
            'past' => $past,
            'hasPast' => $past || Event::query()->past()->exists(),
            'seo' => Seo::make()
                ->title($past ? __('Past Events') : __('Upcoming Events'))
                ->description($past
                    ? __('Events and programmes previously organised or coordinated with Mega Inspire.')
                    : __('Upcoming events, workshops and programmes. Register securely via BCL.my.'))
                ->toArray(),
        ]);
    }

    /**
     * schema.org Event built only from stored fields (no invented prices or availability).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function eventSchema(Event $event, array $data): array
    {
        $availability = match ($event->registration_status) {
            RegistrationStatus::Open => 'https://schema.org/InStock',
            RegistrationStatus::SoldOut => 'https://schema.org/SoldOut',
            RegistrationStatus::ComingSoon => 'https://schema.org/PreOrder',
            default => null,
        };

        $offerUrl = $data['registration_url'];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $data['title'],
            'description' => $data['summary'],
            'startDate' => $event->starts_at->toIso8601String(),
            'endDate' => $event->ends_at?->toIso8601String(),
            'eventStatus' => 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'image' => $data['image'] ? [$data['image']] : null,
            'location' => ($event->venue || $event->city) ? array_filter([
                '@type' => 'Place',
                'name' => $event->venue ?: $event->city,
                'address' => array_filter([
                    '@type' => 'PostalAddress',
                    'addressLocality' => $event->city,
                    'addressRegion' => $event->state?->getLabel(),
                    'addressCountry' => 'MY',
                ]),
            ]) : null,
            'organizer' => ['@type' => 'Organization', 'name' => $event->organiser ?: 'Mega Inspire Enterprise', 'url' => config('app.url')],
            'offers' => ($offerUrl || $event->is_free) ? array_filter([
                '@type' => 'Offer',
                'url' => $offerUrl ?: LocaleUrl::to('/events/'.$event->slug),
                'price' => $event->is_free ? '0' : null,
                'priceCurrency' => $event->is_free ? config('app.currency', 'MYR') : null,
                'availability' => $availability,
            ], fn ($v) => $v !== null) : null,
        ]);
    }
}
