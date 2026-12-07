<?php

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ChangeInquiryStatus
{
    public function handle(Inquiry $inquiry, InquiryStatus $to, User $by, ?string $remarks = null): void
    {
        Gate::forUser($by)->authorize('update', $inquiry);
        $remarks = filled($remarks) ? trim($remarks) : null;

        if ($to === $inquiry->status) {
            throw ValidationException::withMessages(['status' => 'The inquiry already has this status.']);
        }
        if (in_array($to, [InquiryStatus::Lost, InquiryStatus::Cancelled], true) && $remarks === null) {
            throw ValidationException::withMessages(['remarks' => 'Please give a reason.']);
        }
        if ($to === InquiryStatus::Assigned && $inquiry->assigned_to === null) {
            throw ValidationException::withMessages(['status' => 'Assign the inquiry to a staff member instead.']);
        }

        DB::transaction(function () use ($inquiry, $to, $by, $remarks): void {
            $inquiry->lost_reason = $to === InquiryStatus::Lost ? $remarks : null;
            if (! $to->isClosed()) {
                $inquiry->closed_at = null;
            }
            $inquiry->transitionTo($to, $by, $remarks);
        });
    }
}
