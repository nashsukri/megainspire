<?php

namespace App\Http\Middleware;

use App\Modules\Core\Support\LocaleUrl;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * The locale comes from the URL: public routes are registered for English (/) and Bahasa Melayu
 * (/ms) with a "locale" route attribute. Everything else (InspireONE, files) uses English.
 */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route()?->getAction('locale');

        if (! in_array($locale, LocaleUrl::locales(), true)) {
            $locale = config('app.locale');
        }

        app()->setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
