<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Models\Company;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Decides who manages a company's expenses and who may record expenses for it. */
final class SyncCompanyMembers
{
    /** Active staff who can use the expense tracker. */
    public static function eligibleUsers(): Builder
    {
        return User::query()->where('is_active', true)->permission('expenses.use')->orderBy('name');
    }

    /**
     * @param  array<int|string>  $managerIds
     * @param  array<int|string>  $memberIds  ignored for users who are also managers
     */
    public function handle(Company $company, array $managerIds, array $memberIds, User $by): void
    {
        Gate::forUser($by)->authorize('update', $company);

        $managerIds = array_map(intval(...), $managerIds);
        if ($managerIds === []) {
            throw ValidationException::withMessages(['manager_ids' => 'Choose at least one manager.']);
        }

        $roles = array_fill_keys(array_map(intval(...), $memberIds), CompanyRole::Member->value);
        $roles = array_replace($roles, array_fill_keys($managerIds, CompanyRole::Manager->value));
        $before = $this->roles($company);

        // People already in the company may stay, even if their account was deactivated since.
        $new = array_diff(array_keys($roles), array_keys($before));
        if (self::eligibleUsers()->whereKey($new)->count() !== count($new)) {
            throw ValidationException::withMessages(['member_ids' => 'One of these people cannot use the expense tracker.']);
        }

        $company->members()->sync(array_map(fn (string $role) => ['role' => $role], $roles));
        $company->unsetRelation('members');

        $after = $this->roles($company);
        if ($before !== $after) {
            AuditLog::record('members_changed', $company, ['members' => $before], ['members' => $after]);
        }
    }

    /** @return array<int, string> user ID => role */
    private function roles(Company $company): array
    {
        return $company->members()->orderBy('users.id')->get()
            ->mapWithKeys(fn (User $user) => [$user->getKey() => $user->pivot->role])->all();
    }
}
