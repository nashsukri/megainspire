<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Partners\Models\Partner;

class PartnerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('partners.view');
    }

    public function view(User $user, Partner $partner): bool
    {
        return $user->can('partners.view');
    }

    /** Partners register via the public form only. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Partner $partner): bool
    {
        return $user->can('partners.manage');
    }

    public function review(User $user, Partner $partner): bool
    {
        return $user->can('partners.review');
    }

    public function delete(User $user, Partner $partner): bool
    {
        return $user->can('partners.manage');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('partners.manage');
    }

    public function forceDelete(User $user, Partner $partner): bool
    {
        return false;
    }

    public function downloadDocuments(User $user, Partner $partner): bool
    {
        return $user->can('partner_documents.download');
    }
}
