<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Notifications\BillsToPay;
use App\Modules\Expenses\Support\UnpaidBill;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Looks at everybody's bills once a day and sends each person at most one reminder. */
class SendBillReminders
{
    /** @return int how many people were reminded */
    public function handle(): int
    {
        return User::query()->where('is_active', true)->whereNotNull('bill_reminder_days')->get()
            ->filter(fn (User $user) => DB::transaction(fn () => $this->claimToday($user) && $this->remind($user)))
            ->count();
    }

    /** Only one run a day gets through, even when two overlap. Not a change for the audit log. */
    private function claimToday(User $user): bool
    {
        $today = CarbonImmutable::today()->toDateString();

        return DB::table('users')->where('id', $user->getKey())
            ->where(fn ($query) => $query->whereNull('bills_checked_on')->orWhere('bills_checked_on', '<', $today))
            ->update(['bills_checked_on' => $today]) === 1;
    }

    private function remind(User $user): bool
    {
        if (! UnpaidBill::for($user)->contains(fn (UnpaidBill $bill) => $bill->needsReminder($user->bill_reminder_days))) {
            return false;
        }

        $user->notify(new BillsToPay);

        return true;
    }
}
