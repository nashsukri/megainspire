<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Baseline security headers and a Content-Security-Policy for every web response. InspireONE
 * (Filament/Livewire/Alpine) needs inline and evaluated scripts, so its policy allows those, but
 * only this site's own files, connections, frames and form targets. Public pages are stricter.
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

        if (! $request->is('up') && ! $viteDevServer) {
            $response->headers->set('Content-Security-Policy', $this->policy($request));
        }

        return $response;
    }

    protected function isPublicPage(Request $request): bool
    {
        return ! $request->is('admin', 'admin/*', 'livewire*', 'filament/*');
    }

    protected function policy(Request $request): string
    {
        // Public images may live on a separate disk/CDN host (filesystems.disks.public.url).
        $mediaHost = parse_url((string) config('filesystems.disks.public.url'), PHP_URL_HOST);
        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $public = $this->isPublicPage($request);
        $img = trim("'self' data: blob:".($mediaHost && $mediaHost !== $appHost ? ' https://'.$mediaHost : ''));

        return implode('; ', array_filter([
            "default-src 'self'",
            $public ? "script-src 'self'" : "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
            // Uploads in InspireONE prepare photos in a worker made by the page itself.
            $public ? null : "worker-src 'self' blob:",
            // Vue binds style attributes; no external stylesheets or fonts are used.
            "style-src 'self' 'unsafe-inline'",
            "img-src {$img}",
            "font-src 'self' data:",
            $public ? "connect-src 'self'" : "connect-src 'self' blob: data:",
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
