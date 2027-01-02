<?php

namespace App\Policies;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use Illuminate\Database\Eloquent\Model;

/** Setting up companies. It gives no access to their expenses: that needs membership (ExpensePolicy). */
class CompanyPolicy extends PermissionPolicy
{
    protected string $viewPermission = 'expenses.manage_companies';

    protected string $managePermission = 'expenses.manage_companies';

    /** A company with expenses or commitments can only be archived. */
    public function delete(User $user, Model $model): bool
    {
        return parent::delete($user, $model)
            && ! Expense::withTrashed()->where('company_id', $model->getKey())->exists()
            && ! Commitment::query()->where('company_id', $model->getKey())->orWhere('split_company_id', $model->getKey())->exists();
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
