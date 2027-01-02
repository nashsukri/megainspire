<?php

namespace App\Modules\Identity\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

/** Turns two-step login off for somebody who lost their phone and recovery codes. */
final class ResetTwoStepLogin
{
    /** @param ?User $by the staff member who resets it, or null from the server's command line */
    public function handle(User $user, ?User $by): void
    {
        if ($by !== null) {
            Gate::forUser($by)->authorize('resetTwoStepLogin', $user);
        }

        $user->forceFill(['app_authentication_secret' => null, 'app_authentication_recovery_codes' => null])->save();
    }
}
