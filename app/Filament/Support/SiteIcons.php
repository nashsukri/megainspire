<?php

namespace App\Filament\Support;

/** Icon names available in resources/js/Components/ui/Icon.vue (no external icon sets). */
final class SiteIcons
{
    public const NAMES = [
        'calendar', 'microphone', 'academic', 'device', 'clipboard', 'ticket', 'card', 'qr', 'certificate',
        'chart', 'store', 'truck', 'star', 'users', 'globe', 'phone', 'mail', 'map-pin', 'clock', 'user',
        'sparkles', 'layers', 'shield', 'wallet', 'target', 'link', 'photo',
    ];

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(self::NAMES, array_map(fn ($n) => ucwords(str_replace('-', ' ', $n)), self::NAMES));
    }
}
