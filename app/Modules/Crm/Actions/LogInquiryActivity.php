<?php

namespace App\Modules\Crm\Actions;

use App\Models\User;
use App\Modules\Crm\Enums\ActivityType;
use App\Modules\Crm\Enums\InquiryStatus;
use App\Modules\Crm\Models\Inquiry;
use App\Modules\Crm\Models\InquiryActivity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Records a call, email, meeting, note or scheduled follow-up against an inquiry. */
final class LogInquiryActivity
{
    /** @param array{type: ActivityType|string, subject?: ?string, body?: ?string, due_at?: mixed} $data */
    public function handle(Inquiry $inquiry, User $by, array $data): InquiryActivity
    {
        Gate::forUser($by)->authorize('update', $inquiry);
        $type = $data['type'] instanceof ActivityType ? $data['type'] : ActivityType::from($data['type']);

        return DB::transaction(function () use ($inquiry, $by, $data, $type): InquiryActivity {
            $activity = $inquiry->activities()->create([
                'user_id' => $by->getKey(),
                'type' => $type,
                'subject' => $data['subject'] ?? null,
                'body' => $data['body'] ?? null,
                'due_at' => filled($data['due_at'] ?? null) ? Carbon::parse($data['due_at']) : null,
                // Logged interactions are done; only follow-ups are open tasks.
                'completed_at' => $type === ActivityType::FollowUp ? null : now(),
            ]);

            if (in_array($type, [ActivityType::Call, ActivityType::Email, ActivityType::Meeting], true)) {
                $inquiry->forceFill(['last_contacted_at' => now()])->save();
                if (in_array($inquiry->status, [InquiryStatus::New, InquiryStatus::Assigned], true)) {
                    $inquiry->transitionTo(InquiryStatus::Contacted, $by, __('First contact logged'));
                }
            }

            return $activity;
        });
    }
}
