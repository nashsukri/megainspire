<?php

namespace App\Modules\Identity\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Limits wrong passwords for one account, whatever addresses they come from; Filament's own limit is
 * per address. An address that signed in to the account before is exempt (Filament's limit still
 * applies), so that a stranger typing wrong passwords cannot lock the owner out.
 */
final class AccountLoginLimit
{
    public const MAX_FAILURES = 10;

    private const WINDOW_SECONDS = 900;

    private const KNOWN_ADDRESS_DAYS = 60;

    public static function secondsToWait(string $email, ?string $ip): int
    {
        return ! Cache::has(self::knownKey($email, $ip)) && RateLimiter::tooManyAttempts(self::key($email), self::MAX_FAILURES)
            ? RateLimiter::availableIn(self::key($email))
            : 0;
    }

    public static function failed(string $email): void
    {
        RateLimiter::hit(self::key($email), self::WINDOW_SECONDS);
    }

    public static function succeeded(string $email, ?string $ip): void
    {
        Cache::put(self::knownKey($email, $ip), true, now()->addDays(self::KNOWN_ADDRESS_DAYS));
    }

    private static function key(string $email): string
    {
        return 'login-account:'.hash('sha256', Str::lower(trim($email)));
    }

    private static function knownKey(string $email, ?string $ip): string
    {
        return 'login-known:'.hash('sha256', Str::lower(trim($email)).'|'.$ip);
    }
}
