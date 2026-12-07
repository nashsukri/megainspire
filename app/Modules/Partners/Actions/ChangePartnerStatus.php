<?php

namespace App\Modules\Partners\Actions;

use App\Models\User;
use App\Modules\Partners\Enums\PartnerStatus;
use App\Modules\Partners\Models\Partner;
use App\Modules\Partners\Notifications\PartnerStatusUpdated;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/**
 * Partner review workflow (approve / reject / suspend / verify / reopen).
 * Authorisation and transition rules are enforced here, whatever UI calls it.
 */
class ChangePartnerStatus
{
    public function handle(Partner $partner, PartnerStatus $to, User $by, ?string $remarks = null, bool $notifyApplicant = true): Partner
    {
        if (! Gate::forUser($by)->allows('review', $partner)) {
            throw new AuthorizationException('You are not allowed to review partner applications.');
        }

        if (! $partner->status->canTransitionTo($to)) {
            throw ValidationException::withMessages([
                'status' => "A partner cannot move from {$partner->status->getLabel()} to {$to->getLabel()}.",
            ]);
        }

        $remarks = filled($remarks) ? trim($remarks) : null;
        if ($to->requiresRemarks() && $remarks === null) {
            throw ValidationException::withMessages(['remarks' => 'Please give a reason for this decision.']);
        }

        $partner->transitionTo($to, $by, $remarks);

        if ($notifyApplicant && in_array($to, [PartnerStatus::Approved, PartnerStatus::Rejected, PartnerStatus::Suspended], true)) {
            Notification::route('mail', [$partner->email => $partner->contact_person])
                ->notify((new PartnerStatusUpdated($partner, $to))->locale($partner->locale));
        }

        return $partner;
    }

    /** Public listing is only possible for approved partners who consented. */
    public function setListing(Partner $partner, bool $listed, User $by): Partner
    {
        if (! Gate::forUser($by)->allows('review', $partner)) {
            throw new AuthorizationException('You are not allowed to change partner listings.');
        }

        if ($listed && ($partner->status !== PartnerStatus::Approved || ! $partner->public_listing_consent)) {
            throw ValidationException::withMessages([
                'is_publicly_listed' => 'Only approved partners who consented to public listing can be listed.',
            ]);
        }

        $partner->forceFill(['is_publicly_listed' => $listed])->save();

        return $partner;
    }
}
