<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\Ledgers;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Records the payment of one month of a commitment as an ordinary expense. */
final class PayCommitment
{
    public function __construct(private SaveExpense $saveExpense) {}

    /** @param array<string, mixed> $data amount, spent_on, payment_method and optionally paid_personally and the receipt */
    public function handle(Commitment $commitment, CarbonImmutable $month, array $data, User $by): Expense
    {
        Gate::forUser($by)->authorize('pay', $commitment);
        $month = $month->startOfMonth();

        return DB::transaction(function () use ($commitment, $month, $data, $by): Expense {
            // Locked, so that a double tap cannot pay the same month twice.
            Commitment::query()->whereKey($commitment->getKey())->lockForUpdate()->firstOrFail();

            if (! $commitment->isActiveIn($month) || $commitment->payments()->whereDate('commitment_month', $month)->exists()) {
                throw ValidationException::withMessages(['amount' => 'This month is already paid or does not need paying.']);
            }

            $expense = $this->saveExpense->handle([
                'ledger' => $commitment->company_id ?? Ledgers::PERSONAL,
                'category' => $commitment->category,
                'merchant' => $commitment->merchant ?? $commitment->name,
                'notes' => $commitment->name.', '.$month->format('F Y'),
            ] + $data, $by);
            $expense->forceFill(['commitment_id' => $commitment->getKey(), 'commitment_month' => $month])->saveQuietly();

            return $expense;
        });
    }
}
