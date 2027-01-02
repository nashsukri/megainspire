<?php

namespace App\Modules\Expenses\Support;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Expense;
use Illuminate\Support\Collection;

/** The categories for personal or company expenses, with the ones this person uses most first. */
final class CategoryChoices
{
    /** @return Collection<int, ExpenseCategory> counted over the last three months; otherwise the normal order */
    public static function byUse(User $user, bool $company): Collection
    {
        $used = Expense::query()->where('user_id', $user->getKey())->where('spent_on', '>=', today()->subMonths(3))
            ->when($company, fn ($query) => $query->whereNotNull('company_id'), fn ($query) => $query->whereNull('company_id'))
            ->toBase()->select('category')->selectRaw('COUNT(*) AS uses')->groupBy('category')->pluck('uses', 'category');

        return collect(ExpenseCategory::for($company))
            ->sortByDesc(fn (ExpenseCategory $category) => (int) ($used[$category->value] ?? 0))->values();
    }
}
