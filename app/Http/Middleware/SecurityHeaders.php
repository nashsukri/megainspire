<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers for every web response, plus a Content-Security-Policy for the
 * public website. InspireONE (Filament/Livewire/Alpine) needs inline/eval script support, so the
 * strict policy is limited to public pages; the admin keeps the baseline headers.
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // The Vite dev server (hot reload) needs scripts from another origin: skip the policy for it, but
        // only in local development, so tests and servers keep it even if a stray public/hot file exists.
        $viteDevServer = app()->environment('local') && Vite::isRunningHot();

        if ($this->isPublicPage($request) && ! $viteDevServer) {
            $response->headers->set('Content-Security-Policy', $this->policy($request));
        }

        return $response;
    }

    protected function isPublicPage(Request $request): bool
    {
        return ! $request->is('admin', 'admin/*', 'livewire*', 'filament/*', 'up');
    }

    protected function policy(Request $request): string
    {
        // Public images may live on a separate disk/CDN host (filesystems.disks.public.url).
        $mediaHost = parse_url((string) config('filesystems.disks.public.url'), PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $img = trim("'self' data: blob:".($mediaHost && $mediaHost !== $appHost ? ' https://'.$mediaHost : ''));

        return implode('; ', array_filter([
            "default-src 'self'",
            "script-src 'self'",
            // Vue binds style attributes; no external stylesheets or fonts are used.
            "style-src 'self' 'unsafe-inline'",
            "img-src {$img}",
            "font-src 'self' data:",
            "connect-src 'self'",
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            // Forms post to this site only; BCL.my and WhatsApp are opened as links, not form targets.
            "form-action 'self'",
            "frame-ancestors 'self'",
            $request->isSecure() ? 'upgrade-insecure-requests' : null,
        ]));
    }
}
