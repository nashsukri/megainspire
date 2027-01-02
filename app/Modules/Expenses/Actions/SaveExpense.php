<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Models\Expense;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Creates or changes an expense; `ledger` is "personal" or the ID of a company the owner belongs to. */
final class SaveExpense
{
    public const PERSONAL = 'personal';

    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by, ?Expense $expense = null): Expense
    {
        $expense
            ? Gate::forUser($by)->authorize('update', $expense)
            : Gate::forUser($by)->authorize('create', Expense::class);

        $expense ??= (new Expense)->user()->associate($by);
        $oldReceipt = $expense->receipt_path;

        // Only the owner decides where an expense belongs; a manager corrects the other details.
        if ($expense->user_id === $by->getKey()) {
            $expense->company_id = $this->companyId($data['ledger'] ?? null, $expense, $by);
        }

        $expense->fill(Arr::only($data, [
            'spent_on', 'amount', 'category', 'merchant', 'payment_method', 'paid_personally', 'notes', 'receipt_path', 'receipt_name',
        ]));

        if (! in_array($expense->category, ExpenseCategory::for(company: ! $expense->isPersonal()), true)) {
            throw ValidationException::withMessages(['category' => 'Choose a category from the list.']);
        }

        if ($expense->isPersonal()) {
            $expense->paid_personally = false;
        }
        // File names come from the sender's device: keep them short and free of path separators.
        $expense->receipt_name = $expense->receipt_path === null
            ? null
            : mb_substr(str_replace(['/', '\\'], '-', (string) $expense->receipt_name), -200);

        $expense->save();

        if ($oldReceipt && $oldReceipt !== $expense->receipt_path) {
            DB::afterCommit(fn () => Storage::disk(Expense::RECEIPT_DISK)->delete($oldReceipt));
        }

        return $expense->unsetRelation('company');
    }

    private function companyId(mixed $ledger, Expense $expense, User $owner): ?int
    {
        if ($ledger === self::PERSONAL) {
            return null;
        }

        $id = ctype_digit((string) $ledger) ? (int) $ledger : 0;
        // An expense may stay in a company that has been archived since.
        $allowed = Company::query()->whereKey($id)->forMember($owner)
            ->when($expense->company_id !== $id, fn ($query) => $query->where('is_active', true))
            ->exists();

        if (! $allowed) {
            throw ValidationException::withMessages(['ledger' => 'Choose Personal or one of your companies.']);
        }

        return $id;
    }
}
