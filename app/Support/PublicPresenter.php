<?php

namespace App\Support;

use App\Modules\Catalogue\Models\BusinessDivision;
use App\Modules\Catalogue\Models\Service;
use App\Modules\Catalogue\Support\DefaultDivisionImage;
use App\Modules\Cms\Models\Banner;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Services\ResponsiveImages;
use App\Modules\Core\Support\RichText;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use App\Modules\Integrations\Bcl\BclLinkService;
use App\Modules\Partners\Models\Partner;
use App\Modules\Portfolio\Models\PortfolioProject;
use Illuminate\Support\Collection;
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

    /** WebP srcset for an uploaded image, or null when no variants exist. */
    public static function srcset(?string $path): ?string
    {
        return app(ResponsiveImages::class)->srcset($path);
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
            // An uploaded photo wins; otherwise the built-in default photo for this division, if any.
            'image' => self::imageUrl($division->image_path) ?? DefaultDivisionImage::url($division->slug),
            'image_srcset' => $division->image_path ? self::srcset($division->image_path) : DefaultDivisionImage::srcset($division->slug),
            'href' => '/solutions/'.$division->slug,
            'services' => $services->take($servicesLimit ?? PHP_INT_MAX)
                ->map(fn (Service $s) => ['name' => $s->translate('name'), 'slug' => $s->slug])->values()->all(),
            'services_total' => $services->count(),
        ];
    }

    public const HERO_SLIDES = 5;

    /**
     * Pictures for the homepage hero slider: live "home_hero" banners from InspireONE first, then the
     * business divisions and Event Consultancy (uploaded photo, else the built-in default photo).
     * Only slides that have a picture are used; at most HERO_SLIDES.
     *
     * @param  Collection<int, Banner>  $banners
     * @param  Collection<int, BusinessDivision>  $divisions
     * @return list<array<string, mixed>>
     */
    public static function heroSlides(Collection $banners, Collection $divisions): array
    {
        $slides = $banners->filter(fn (Banner $b) => filled($b->image_path))->map(fn (Banner $b) => [
            'key' => 'banner-'.$b->id,
            'title' => $b->title,
            'subtitle' => $b->subtitle,
            'href' => $b->cta_url,
            'cta_label' => $b->cta_label,
            'icon' => 'sparkles',
            'image' => self::imageUrl($b->image_path),
            'image_srcset' => self::srcset($b->image_path),
            'image_mobile' => $b->mobile_image_path ? (self::srcset($b->mobile_image_path) ?? self::imageUrl($b->mobile_image_path)) : null,
        ])->values()->all();

        foreach ($divisions as $division) {
            $data = self::division($division);
            $slides[] = [
                'key' => 'division-'.$division->slug,
                'title' => $data['name'],
                'subtitle' => $data['tagline'],
                'href' => $data['href'],
                'cta_label' => null,
                'icon' => $data['icon'],
                'image' => $data['image'],
                'image_srcset' => $data['image_srcset'],
                'image_mobile' => null,
            ];
        }

        $slides[] = [
            'key' => 'event-consultancy',
            'title' => __('Event Consultancy'),
            'subtitle' => __('Expert advice from concept and budget to vendors and on-site coordination.'),
            'href' => '/event-consultancy',
            'cta_label' => null,
            'icon' => 'clipboard',
            'image' => DefaultDivisionImage::url('event-consultancy'),
            'image_srcset' => DefaultDivisionImage::srcset('event-consultancy'),
            'image_mobile' => null,
        ];

        return array_slice(array_values(array_filter($slides, fn (array $slide) => filled($slide['image']))), 0, self::HERO_SLIDES);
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
            'image_srcset' => self::srcset($project->cover_image_path),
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
            'image_srcset' => self::srcset($event->banner_path),
            'registration_status' => $event->registration_status->value,
            'registration_label' => $event->registration_status->getLabel(),
            'registration_url' => $event->registrationUrl(),
        ];
    }

    /** @return array<string, mixed> */
    public static function mediaPost(MediaPost $post): array
    {
        $date = ($post->published_at ?? $post->created_at)?->timezone(config('app.timezone'));

        return [
            'title' => $post->translate('title'),
            'slug' => $post->slug,
            'href' => '/media-centre/'.$post->slug,
            'type' => $post->type,
            'excerpt' => $post->translate('excerpt'),
            'date' => $date?->toDateString(),
            'date_label' => $date?->translatedFormat('j F Y'),
            'image' => self::imageUrl($post->cover_image_path),
            'image_srcset' => self::srcset($post->cover_image_path),
            'has_video' => filled($post->video_url),
        ];
    }

    /** @return array<string, mixed> */
    public static function mediaPostDetail(MediaPost $post): array
    {
        $video = $post->video_url;

        return self::mediaPost($post) + [
            'body' => RichText::sanitize($post->translate('body')),
            // Linked, not embedded: the public CSP allows no third-party frames.
            'video_url' => $video && Str::startsWith($video, 'https://') ? $video : null,
        ];
    }

    /** @return array<string, mixed> */
    public static function projectDetail(PortfolioProject $project): array
    {
        return self::project($project) + [
            'description' => RichText::sanitize($project->translate('description')),
            'client' => $project->client_display_name,
            'division_href' => $project->division ? '/solutions/'.$project->division->slug : null,
            'gallery' => $project->images->map(fn ($image) => [
                'src' => self::imageUrl($image->path),
                'srcset' => self::srcset($image->path),
                'alt' => $image->alt_text ?: $project->translate('title'),
                'caption' => $image->caption,
            ])->values()->all(),
        ];
    }

    /**
     * Event detail with its external BCL.my links. Registration, ticket and payment links are only
     * offered while registration is open; participant access and certificates whenever configured.
     *
     * @return array<string, mixed>
     */
    public static function eventDetail(Event $event): array
    {
        $links = app(BclLinkService::class)->eventLinks($event);
        $open = $event->registration_status === RegistrationStatus::Open;
        $saleTypes = [BclLinkType::Registration, BclLinkType::Ticket, BclLinkType::Payment];

        $actions = [];
        foreach (BclLinkType::cases() as $type) {
            if ($type === BclLinkType::Consultation || ! isset($links[$type->value])) {
                continue;
            }
            if (in_array($type, $saleTypes, true) && ! $open) {
                continue;
            }
            // The registration URL doubles as the ticket fallback: don't show the same link twice.
            if ($type === BclLinkType::Ticket && ($links[BclLinkType::Registration->value] ?? null) === $links[$type->value]) {
                continue;
            }
            $actions[] = ['type' => $type->value, 'label' => $type->getLabel(), 'url' => $links[$type->value]];
        }

        $ends = $event->ends_at?->timezone(config('app.timezone'));

        return self::event($event) + [
            'description' => RichText::sanitize($event->translate('description')),
            'end_label' => $ends && ! $ends->isSameDay($event->starts_at) ? $ends->translatedFormat('j M Y') : null,
            'is_past' => ($event->ends_at ?? $event->starts_at)->isPast(),
            'division' => $event->division?->translate('name'),
            'division_href' => $event->division ? '/solutions/'.$event->division->slug : null,
            'bcl_actions' => $actions,
        ];
    }

    /**
     * Public partner card: only what the partner consented to show (name, categories, coverage).
     * Contact details, documents and internal data are never exposed.
     *
     * @return array<string, mixed>
     */
    public static function partner(Partner $partner): array
    {
        $areas = collect($partner->coverage_areas ?? [])->map(fn ($v) => MalaysianState::tryFrom($v))->filter();

        return [
            'name' => $partner->name,
            'state' => $partner->state?->getLabel(),
            'categories' => $partner->categories->map(fn ($c) => $c->translate('name'))->values()->all(),
            'coverage' => $areas->count() === count(MalaysianState::cases())
                ? [__('Nationwide')]
                : $areas->map(fn (MalaysianState $s) => $s->getLabel())->values()->all(),
        ];
    }
}
