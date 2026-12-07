<?php

namespace App\Modules\Integrations\Bcl;

use App\Modules\Core\Services\SettingsRepository;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Models\Event;

/**
 * Phase 1 BCL.my integration: resolves and validates external URLs only.
 * Ticketing, payment, QR attendance, affiliates and certificates remain on BCL.my.
 */
class BclLinkService
{
    public function __construct(protected SettingsRepository $settings) {}

    public function baseUrl(): string
    {
        return rtrim((string) ($this->settings->get('bcl.base_url') ?: config('inspireone.bcl.base_url')), '/');
    }

    /** Is the URL an https link on an allowed BCL host (or a configured extra host)? */
    public function isAllowedUrl(?string $url): bool
    {
        if (! $url || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (($parts['scheme'] ?? null) !== 'https') {
            return false;
        }

        $host = strtolower($parts['host'] ?? '');
        $allowed = array_merge(
            config('inspireone.bcl.allowed_hosts', []),
            (array) $this->settings->get('bcl.extra_allowed_hosts', []),
        );

        foreach ($allowed as $allowedHost) {
            $allowedHost = strtolower((string) $allowedHost);
            if ($host === $allowedHost || str_ends_with($host, '.'.$allowedHost)) {
                return true;
            }
        }

        return false;
    }

    /** Site-wide BCL links configured in settings (e.g. consultation booking). */
    public function globalLink(BclLinkType $type): ?string
    {
        $url = $this->settings->get('bcl.'.$type->value.'_url');

        return $this->isAllowedUrl($url) ? $url : null;
    }

    /** Event-specific link, falling back to the event's main BCL URL for registration/ticket types. */
    public function eventLink(Event $event, BclLinkType $type): ?string
    {
        $event->loadMissing('bclLinks');

        $mapping = $event->bclLinks->first(fn ($m) => $m->link_type === $type && $m->is_active);
        $url = $mapping?->url;

        if (! $url && in_array($type, [BclLinkType::Registration, BclLinkType::Ticket], true)) {
            $url = $event->bcl_event_url;
        }

        return $this->isAllowedUrl($url) ? $url : null;
    }

    /** @return array<string, string> link_type => url for every valid active link on the event */
    public function eventLinks(Event $event): array
    {
        $links = [];
        foreach (BclLinkType::cases() as $type) {
            if ($url = $this->eventLink($event, $type)) {
                $links[$type->value] = $url;
            }
        }

        return $links;
    }
}
