<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Support\Ledgers;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Creates or changes a monthly commitment, personal or for a company the user manages. */
final class SaveCommitment
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by, ?Commitment $commitment = null): Commitment
    {
        $commitment
            ? Gate::forUser($by)->authorize('update', $commitment)
            : Gate::forUser($by)->authorize('create', Commitment::class);

        $commitment ??= (new Commitment)->user()->associate($by);
        $commitment->company_id = Ledgers::companyId($data['ledger'] ?? null, $by, CompanyRole::Manager, $commitment->company_id);
        if ($commitment->isPersonal()) {
            $commitment->user()->associate($by);
        }

        $commitment->fill(Arr::only($data, $commitment->getFillable()));
        if (! in_array($commitment->category, ExpenseCategory::for(company: ! $commitment->isPersonal()), true)) {
            throw ValidationException::withMessages(['category' => 'Choose a category from the list.']);
        }
        $commitment->save();

        return $commitment->unsetRelation('company');
    }
}
