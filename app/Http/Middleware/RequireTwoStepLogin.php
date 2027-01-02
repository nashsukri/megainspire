<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends accounts that must use two-step login, but have not set it up yet, to the set-up page. */
class RequireTwoStepLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && $user->mustSetUpTwoStepLogin()) {
            return redirect()->guest(Filament::getDefaultPanel()->getSetUpRequiredMultiFactorAuthenticationUrl());
        }

        return $next($request);
    }
}
