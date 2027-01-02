<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Gate;

/** A company manager records that the company paid somebody back, or undoes that. */
final class RecordReimbursement
{
    public function handle(Expense $expense, User $by, CarbonInterface $paidOn): void
    {
        Gate::forUser($by)->authorize('reimburse', $expense);

        $expense->forceFill(['reimbursed_on' => $paidOn, 'reimbursed_by' => $by->getKey()])->save();
    }

    public function undo(Expense $expense, User $by): void
    {
        Gate::forUser($by)->authorize('undoReimbursement', $expense);

        $expense->forceFill(['reimbursed_on' => null, 'reimbursed_by' => null])->save();
    }
}
