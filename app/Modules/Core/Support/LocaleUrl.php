<?php

namespace App\Modules\Core\Support;

use Illuminate\Http\Request;

/**
 * Locale-aware public URLs. English lives at the root, Bahasa Melayu under /ms; the same routes
 * are registered for both (routes/public.php) and the locale is taken from the matched route.
 */
final class LocaleUrl
{
    public const PREFIX = 'ms';

    public const DEFAULT = 'en';

    /** @return list<string> */
    public static function locales(): array
    {
        return array_keys(config('app.supported_locales', [self::DEFAULT => 'English']));
    }

    /** Path for $path in $locale (defaults to the current locale), e.g. /ms/portfolio. */
    public static function path(string $path, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $path = '/'.ltrim($path, '/');

        if ($locale === self::DEFAULT) {
            return $path;
        }

        return '/'.self::PREFIX.($path === '/' ? '' : $path);
    }

    /** Absolute URL for $path in $locale (defaults to the current locale). */
    public static function to(string $path, ?string $locale = null): string
    {
        return url(self::path($path, $locale));
    }

    /** Named public route in the current locale, e.g. route('inquiry.thank-you'). */
    public static function route(string $name, mixed $parameters = [], ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        return route($locale === self::DEFAULT ? $name : self::PREFIX.'.'.$name, $parameters);
    }

    /** The current request's path without the locale prefix ("/" for the home page). */
    public static function basePath(Request $request): string
    {
        $path = '/'.ltrim($request->path(), '/');

        if ($path === '/'.self::PREFIX) {
            return '/';
        }

        return str_starts_with($path, '/'.self::PREFIX.'/') ? substr($path, strlen(self::PREFIX) + 1) : $path;
    }

    /**
     * Absolute URL of the current page in every locale (query string kept), for hreflang and the
     * language switcher. Empty for non-public routes.
     *
     * @return array<string, string>
     */
    public static function alternates(Request $request): array
    {
        if (! $request->route()?->getAction('locale')) {
            return [];
        }

        $base = self::basePath($request);
        $query = $request->getQueryString();

        return collect(self::locales())->mapWithKeys(fn (string $locale) => [
            $locale => self::to($base, $locale).($query ? '?'.$query : ''),
        ])->all();
    }
}
