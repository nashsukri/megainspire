<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\Ledgers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Records the payment of one month of a commitment: one expense for each company that pays. */
final class PayCommitment
{
    public function __construct(private SaveExpense $saveExpense) {}

    /**
     * @param  array<string, mixed>  $data  amount (of the whole bill, or of what is still open), spent_on,
     *                                      payment_method and optionally paid_personally and the receipt
     * @return Collection<int, Expense>
     */
    public function handle(Commitment $commitment, CarbonImmutable $month, array $data, User $by): Collection
    {
        Gate::forUser($by)->authorize('pay', $commitment);
        $month = $month->startOfMonth();

        return DB::transaction(function () use ($commitment, $month, $data, $by): Collection {
            // Locked and read again, so that a double tap cannot pay the same month twice.
            $commitment = Commitment::query()->whereKey($commitment->getKey())->lockForUpdate()->firstOrFail();
            $payers = $commitment->isActiveIn($month) ? array_keys($commitment->unpaidIn($month)) : [];
            if ($payers === []) {
                throw ValidationException::withMessages(['amount' => 'This month is already paid or does not need paying.']);
            }

            $parts = count($payers) + $commitment->paymentsIn($month)->count();
            $shares = Commitment::share((float) $data['amount'], $payers);
            if (min($shares) <= 0) {
                throw ValidationException::withMessages(['amount' => 'This amount is too small to share.']);
            }

            $expenses = new Collection;
            foreach ($shares as $payer => $amount) {
                $expense = $this->saveExpense->handle([
                    'ledger' => $payer === Commitment::PERSONAL ? Ledgers::PERSONAL : $payer,
                    'category' => $commitment->category,
                    'merchant' => $commitment->merchant ?? $commitment->name,
                    'amount' => number_format($amount, 2, '.', ''),
                    'notes' => $this->notes($commitment, $month, count($shares) > 1 ? (float) $data['amount'] : null),
                    // Each expense owns its file: replacing one receipt must not remove the other.
                    'receipt_path' => $expenses->isEmpty() ? $data['receipt_path'] ?? null : $this->copyOf($data['receipt_path'] ?? null),
                ] + $data, $by);
                $expense->forceFill([
                    'commitment_id' => $commitment->getKey(), 'commitment_month' => $month, 'commitment_parts' => $parts,
                ])->saveQuietly();
                $expenses->push($expense);
            }

            return $expenses;
        });
    }

    private function notes(Commitment $commitment, CarbonImmutable $month, ?float $sharedAmount): string
    {
        $total = $commitment->numberOfPayments();

        return collect([
            $commitment->name,
            $month->format('F Y'),
            $total ? "payment {$commitment->numberIn($month)} of $total" : null,
            $sharedAmount ? 'half of '.Expense::money($sharedAmount) : null,
        ])->filter()->implode(', ');
    }

    private function copyOf(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $copy = dirname($path).'/'.Str::random(40).'.'.pathinfo($path, PATHINFO_EXTENSION);
        Storage::disk(Expense::RECEIPT_DISK)->copy($path, $copy);

        return $copy;
    }
}
