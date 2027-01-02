<?php

namespace App\Modules\Expenses\Support;

use App\Models\User;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Models\Company;
use Illuminate\Validation\ValidationException;

/** The choice between "personal" and one of the user's companies. */
final class Ledgers
{
    public const PERSONAL = 'personal';

    /**
     * @param  ?CompanyRole  $role  only companies where the user has this role
     * @param  ?int  $current  kept in the list when that company has been archived since
     * @return array<int|string, string> "personal" or company ID => name
     */
    public static function options(User $user, ?CompanyRole $role = null, ?int $current = null): array
    {
        return [self::PERSONAL => 'Personal'] + Company::query()
            ->forMember($user, $role)
            ->where(fn ($query) => $query->where('is_active', true)->when($current, fn ($q, int $id) => $q->orWhere('companies.id', $id)))
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    /** The company ID for a choice, or null for personal; refuses anything the user may not choose. */
    public static function companyId(mixed $choice, User $user, ?CompanyRole $role = null, ?int $current = null): ?int
    {
        if (! array_key_exists((string) $choice, self::options($user, $role, $current))) {
            throw ValidationException::withMessages(['ledger' => 'Choose Personal or one of your companies.']);
        }

        return $choice === self::PERSONAL ? null : (int) $choice;
    }
}
