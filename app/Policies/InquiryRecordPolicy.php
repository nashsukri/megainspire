<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Crm\Models\InquiryActivity;
use App\Modules\Crm\Models\InquiryStatusHistory;
use Illuminate\Support\Facades\Gate;

/**
 * Follow-up records and status history inherit access from their inquiry.
 * History is append-only; activities are created through LogInquiryActivity.
 */
class InquiryRecordPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAny(['inquiries.view_any', 'inquiries.view_assigned']);
    }

    public function view(User $user, InquiryActivity|InquiryStatusHistory $record): bool
    {
        return $record->inquiry !== null && Gate::forUser($user)->allows('view', $record->inquiry);
    }

    public function create(User $user): bool
    {
        return false;
    }

    /** Completing or editing a follow-up: its author, or anyone with global inquiry access, who can update the inquiry. */
    public function update(User $user, InquiryActivity|InquiryStatusHistory $record): bool
    {
        return $record instanceof InquiryActivity
            && $record->inquiry !== null
            && Gate::forUser($user)->allows('update', $record->inquiry)
            && ($record->user_id === $user->getKey() || $user->can('inquiries.view_any'));
    }

    public function delete(User $user, InquiryActivity|InquiryStatusHistory $record): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
