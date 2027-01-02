<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/** Creates or changes an expense; `ledger` is "personal" or the ID of a company the owner belongs to. */
final class SaveExpense
{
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
            $expense->company_id = Ledgers::companyId($data['ledger'] ?? null, $by, current: $expense->company_id);
            // Moved elsewhere: it no longer pays that commitment.
            if ($expense->exists && $expense->isDirty('company_id')) {
                $expense->forceFill(['commitment_id' => null, 'commitment_month' => null, 'commitment_parts' => null]);
            }
        }

        $expense->fill(Arr::only($data, [
            'spent_on', 'amount', 'category', 'merchant', 'paid_personally', 'notes', 'receipt_path', 'receipt_name',
        ]));

        if (array_key_exists('payment_method', $data)) {
            PaymentChoices::apply($expense, $data['payment_method'], $by);
        }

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
}
