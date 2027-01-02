<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs staff out after inspireone.idle_minutes without activity. Livewire requests do not count as
 * activity, because background checks (notifications) would keep an unattended screen signed in; the
 * page reports real taps and typing to admin/still-here (resources/views/filament/idle-logout).
 */
class LogOutWhenIdle
{
    private const KEY = 'staff.last_active';

    /** The page reports activity at most this often (seconds), so the server allows that much extra. */
    public const REPORT_EVERY = 30;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $session = $request->session();
        $last = $session->get(self::KEY);
        $limit = config('inspireone.idle_minutes') * 60 + self::REPORT_EVERY;

        if ($last !== null && now()->timestamp - $last > $limit) {
            Auth::guard('web')->logout();
            $session->invalidate();
            $session->regenerateToken();

            return redirect()->guest(Filament::getDefaultPanel()->getLoginUrl());
        }

        if ($last === null || ! $request->hasHeader('X-Livewire')) {
            $session->put(self::KEY, now()->timestamp);
        }

        return $next($request);
    }
}
