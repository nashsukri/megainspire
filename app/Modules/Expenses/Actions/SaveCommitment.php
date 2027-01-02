<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\SplitType;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Creates or changes a commitment, personal or for a company the user manages. */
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
        $this->share($commitment, $data, $by);

        $commitment->fill(Arr::except(Arr::only($data, $commitment->getFillable()), 'payment_method'));
        if (array_key_exists('payment_method', $data)) {
            PaymentChoices::apply($commitment, $data['payment_method'], $by);
        }
        if ($commitment->every_months !== BillFrequency::Monthly) {
            $commitment->due_day = $commitment->starts_on->day; // the form asks for one date, not a day and a month
        }
        if (! in_array($commitment->category, ExpenseCategory::for(company: ! $commitment->isPersonal()), true)) {
            throw ValidationException::withMessages(['category' => 'Choose a category from the list.']);
        }
        if ($commitment->isPersonal()) {
            $commitment->paid_personally = false;
        }
        $commitment->save();

        return $commitment->unsetRelation('company')->unsetRelation('splitCompany');
    }

    /** @param array<string, mixed> $data */
    private function share(Commitment $commitment, array $data, User $by): void
    {
        if ($commitment->isPersonal() || blank($data['split_company_id'] ?? null)) {
            $commitment->forceFill(['split_company_id' => null, 'split_type' => null]);

            return;
        }

        $second = Ledgers::companyId($data['split_company_id'], $by, CompanyRole::Manager, $commitment->split_company_id);
        $type = $data['split_type'] ?? null;
        $type = $type instanceof SplitType ? $type : SplitType::tryFrom((string) $type);
        if ($second === null || $second === $commitment->company_id || $type === null) {
            throw ValidationException::withMessages(['split_company_id' => 'Choose another company and how to share.']);
        }

        $commitment->forceFill(['split_company_id' => $second, 'split_type' => $type]);
    }
}
