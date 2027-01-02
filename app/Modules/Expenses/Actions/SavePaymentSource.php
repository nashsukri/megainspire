<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\PaymentSource;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/** Adds or changes one of the user's own ways to pay. */
final class SavePaymentSource
{
    /** @param array<string, mixed> $data */
    public function handle(array $data, User $by, ?PaymentSource $source = null): PaymentSource
    {
        $source
            ? Gate::forUser($by)->authorize('update', $source)
            : Gate::forUser($by)->authorize('create', PaymentSource::class);

        $source ??= (new PaymentSource)->user()->associate($by);
        $source->fill(Arr::only($data, ['method', 'name', 'is_active']));
        $source->name = trim((string) $source->name);

        // The last four digits are fine; a card or account number does not belong in a label.
        if (preg_match_all('/\d/', $source->name) > 6) {
            throw ValidationException::withMessages(['name' => 'Use a short name such as CIMB, not the card or account number.']);
        }
        $taken = PaymentSource::query()->where('user_id', $source->user_id)->where('method', $source->method)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($source->name)])
            ->when($source->exists, fn ($query) => $query->whereKeyNot($source->getKey()))->exists();
        if ($taken) {
            throw ValidationException::withMessages(['name' => 'You already have this one.']);
        }

        return DB::transaction(function () use ($source): PaymentSource {
            $kindChanged = $source->exists && $source->isDirty('method');
            $source->save();
            if ($kindChanged) {
                Expense::withTrashed()->where('payment_source_id', $source->getKey())->toBase()->update(['payment_method' => $source->method->value]);
                Commitment::query()->where('payment_source_id', $source->getKey())->toBase()->update(['payment_method' => $source->method->value]);
            }

            return $source;
        });
    }
}
