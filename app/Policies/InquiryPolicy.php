<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Crm\Models\Inquiry;

/**
 * Record-level access: staff with inquiries.view_any see every inquiry; staff with only
 * inquiries.view_assigned see and update only inquiries assigned to them.
 */
class InquiryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['inquiries.view_any', 'inquiries.view_assigned']);
    }

    public function view(User $user, Inquiry $inquiry): bool
    {
        return $user->can('inquiries.view_any')
            || ($user->can('inquiries.view_assigned') && $inquiry->assigned_to === $user->getKey());
    }

    /** Inquiries originate from the public form only. */
    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Inquiry $inquiry): bool
    {
        return $user->can('inquiries.update') && $this->view($user, $inquiry);
    }

    public function assign(User $user, ?Inquiry $inquiry = null): bool
    {
        return $user->can('inquiries.assign');
    }

    public function delete(User $user, Inquiry $inquiry): bool
    {
        return $user->can('inquiries.delete');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('inquiries.delete');
    }

    public function restore(User $user, Inquiry $inquiry): bool
    {
        return $user->can('inquiries.delete');
    }

    public function forceDelete(User $user, Inquiry $inquiry): bool
    {
        return false;
    }

    public function downloadAttachment(User $user, Inquiry $inquiry): bool
    {
        return $this->view($user, $inquiry);
    }
}
