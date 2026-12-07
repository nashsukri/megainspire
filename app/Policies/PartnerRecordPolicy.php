<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Partner documents and status history: visible to partner viewers, never edited directly.
 * Documents arrive with the application; history is written only by the review workflow.
 * Downloads are authorised separately (PartnerPolicy::downloadDocuments).
 */
class PartnerRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('partners.view');
    }

    public function view(User $user, Model $record): bool
    {
        return $user->can('partners.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Model $record): bool
    {
        return false;
    }

    public function delete(User $user, Model $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
