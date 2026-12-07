<?php

namespace App\Support;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Events\Models\Event;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Maps models to the minimal, public-safe arrays sent to Vue pages.
 * Only whitelisted fields leave the server (no internal notes, IDs of staff, etc.).
 */
final class PublicPresenter
{
    public static function imageUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        return Str::startsWith($path, ['http://', 'https://']) ? $path : Storage::disk('public')->url($path);
    }

    /** @return array<string, mixed> */
    public static function division(BusinessDivision $division, ?int $servicesLimit = null): array
    {
        $services = $division->relationLoaded('services') ? $division->services : collect();

        return [
            'slug' => $division->slug,
            'name' => $division->translate('name'),
            'tagline' => $division->translate('tagline'),
            'summary' => $division->translate('summary'),
            'icon' => $division->icon,
            'image' => self::imageUrl($division->image_path),
            'href' => '/solutions/'.$division->slug,
            'services' => $services->take($servicesLimit ?? PHP_INT_MAX)
                ->map(fn (Service $s) => ['name' => $s->translate('name'), 'slug' => $s->slug])->values()->all(),
            'services_total' => $services->count(),
        ];
    }

    /** @return array<string, mixed> */
    public static function project(PortfolioProject $project): array
    {
        return [
            'title' => $project->translate('title'),
            'slug' => $project->slug,
            'href' => '/portfolio/'.$project->slug,
            'category' => $project->category,
            'division' => $project->relationLoaded('division') ? $project->division?->translate('name') : null,
            'event_date' => $project->event_date?->translatedFormat('F Y'),
            'location' => $project->location,
            'summary' => $project->translate('summary'),
            'services' => array_values($project->services_provided ?? []),
            'image' => self::imageUrl($project->cover_image_path),
            'images_count' => $project->images_count ?? null,
        ];
    }

    /** @return array<string, mixed> */
    public static function event(Event $event): array
    {
        $starts = $event->starts_at?->timezone(config('app.timezone'));
        $ends = $event->ends_at?->timezone(config('app.timezone'));

        return [
            'title' => $event->translate('title'),
            'slug' => $event->slug,
            'href' => '/events/'.$event->slug,
            'summary' => $event->translate('summary'),
            'starts_at' => $starts?->toIso8601String(),
            'date_label' => $starts?->translatedFormat('j M Y'),
            'day' => $starts?->format('d'),
            'month' => $starts?->translatedFormat('M'),
            'time_label' => $starts ? $starts->format('g:i a').($ends && $ends->isSameDay($starts) ? ' – '.$ends->format('g:i a') : '') : null,
            'venue' => $event->venue,
            'city' => $event->city,
            'state' => $event->state?->getLabel(),
            'organiser' => $event->organiser,
            'price' => $event->is_free ? __('Free') : $event->ticket_price_display,
            'image' => self::imageUrl($event->banner_path),
            'registration_status' => $event->registration_status->value,
            'registration_label' => $event->registration_status->getLabel(),
            'registration_url' => $event->registrationUrl(),
        ];
    }
}
