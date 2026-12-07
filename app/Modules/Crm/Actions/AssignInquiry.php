<?php

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Notifications\InquiryAssigned;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Assigns an inquiry to an active staff member who is allowed to work on inquiries. */
final class AssignInquiry
{
    /** Active users who can be given leads. */
    public static function eligibleAssignees(): Builder
    {
        return User::query()
            ->where('is_active', true)
            ->permission(['inquiries.view_any', 'inquiries.view_assigned'])
            ->orderBy('name');
    }

    public function handle(Inquiry $inquiry, User $assignee, User $by): void
    {
        Gate::forUser($by)->authorize('assign', $inquiry);

        if (! self::eligibleAssignees()->whereKey($assignee->getKey())->exists()) {
            throw ValidationException::withMessages(['assigned_to' => 'This user cannot be assigned inquiries.']);
        }

        if ($inquiry->assigned_to === $assignee->getKey()) {
            return;
        }

        $inquiry->assignTo($assignee, $by);

        if (! $assignee->is($by)) {
            $assignee->notify(new InquiryAssigned($inquiry, $by));
        }
    }
}
