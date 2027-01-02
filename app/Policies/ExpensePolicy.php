<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;

/**
 * Record-level access. Personal expenses: the owner only, including against Super Admins.
 * Company expenses: the company's managers, and the person who recorded them.
 */
class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.use');
    }

    public function view(User $user, Expense $expense): bool
    {
        return $this->viewAny($user) && ($expense->user_id === $user->getKey() || $this->manages($user, $expense));
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /** Locked once paid back; someone who left the company can still see their old entries. */
    public function update(User $user, Expense $expense): bool
    {
        return $this->view($user, $expense)
            && $expense->reimbursed_on === null
            && ($expense->isPersonal() || $expense->company->roleOf($user) !== null);
    }

    public function delete(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    public function restore(User $user, Expense $expense): bool
    {
        return $this->update($user, $expense);
    }

    public function forceDelete(User $user, Expense $expense): bool
    {
        return false;
    }

    public function reimburse(User $user, Expense $expense): bool
    {
        return $this->viewAny($user) && ! $expense->trashed()
            && $expense->isAwaitingReimbursement() && $this->manages($user, $expense);
    }

    public function undoReimbursement(User $user, Expense $expense): bool
    {
        return $this->viewAny($user) && ! $expense->trashed()
            && $expense->reimbursed_on !== null && $this->manages($user, $expense);
    }

    private function manages(User $user, Expense $expense): bool
    {
        return ! $expense->isPersonal() && $expense->company->isManagedBy($user);
    }
}
