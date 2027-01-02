<?php

namespace App\Modules\Expenses\Support;

use App\Models\User;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\PaymentSource;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** What "Paid with" offers: the person's own ways to pay ("source-5") and the general ones ("cash"). */
final class PaymentChoices
{
    private const PREFIX = 'source-';

    /**
     * Cash, then their own, then the general kinds they have not named one of.
     *
     * @param  ?string  $current  the choice already made, kept in the list whatever happened since
     * @return array<string, string> choice => label
     */
    public static function options(User $user, ?string $current = null): array
    {
        $own = self::sources($user, $current);
        $named = $own->mapWithKeys(fn (PaymentSource $source) => [self::key($source) => $source->label()])->all();
        $general = collect(PaymentMethod::cases())
            ->reject(fn (PaymentMethod $method) => $method === PaymentMethod::Cash
                || ($current !== $method->value && $own->contains('method', $method)))
            ->mapWithKeys(fn (PaymentMethod $method) => [$method->value => $method->getLabel()])->all();

        return [PaymentMethod::Cash->value => PaymentMethod::Cash->getLabel()] + $named + $general;
    }

    /** @return array<string, Heroicon> */
    public static function icons(User $user, ?string $current = null): array
    {
        return collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $method) => [$method->value => $method->getIcon()])
            ->merge(self::sources($user, $current)->mapWithKeys(fn (PaymentSource $source) => [self::key($source) => $source->method->getIcon()]))
            ->all();
    }

    public static function key(PaymentSource $source): string
    {
        return self::PREFIX.$source->getKey();
    }

    /** The choice a record was saved with. */
    public static function of(Expense|Commitment $record): string
    {
        return $record->payment_source_id === null ? $record->payment_method->value : self::PREFIX.$record->payment_source_id;
    }

    /** The general kind, or the person's first own one once that has taken its place. */
    public static function usual(PaymentMethod $method, User $user): string
    {
        $own = self::sources($user, null)->firstWhere('method', $method);

        return $own && $method !== PaymentMethod::Cash ? self::key($own) : $method->value;
    }

    /** The usual way to pay a bill; when a colleague set it up, only its kind: their cards are not this person's. */
    public static function forPaying(Commitment $commitment, User $user): string
    {
        return $commitment->paymentSource?->user_id === $user->getKey()
            ? self::of($commitment)
            : $commitment->payment_method->value;
    }

    /** Puts the choice on the record; refuses somebody else's way to pay unless the record already has it. */
    public static function apply(Expense|Commitment $record, mixed $choice, User $user): void
    {
        $choice = $choice instanceof PaymentMethod ? $choice->value : (string) $choice;
        $source = str_starts_with($choice, self::PREFIX)
            ? self::sources($user, $record->payment_source_id === null ? null : self::of($record))
                ->first(fn (PaymentSource $source) => self::key($source) === $choice)
            : null;
        $method = $source?->method ?? PaymentMethod::tryFrom($choice);
        if ($method === null) {
            throw ValidationException::withMessages(['payment_method' => 'Choose how it was paid from the list.']);
        }

        $record->payment_method = $method;
        $record->paymentSource()->associate($source);
    }

    /** @return array<string, string> every own way to pay, also those switched off, and all general kinds */
    public static function filters(User $user): array
    {
        return PaymentSource::query()->where('user_id', $user->getKey())->orderBy('name')->get()
            ->mapWithKeys(fn (PaymentSource $source) => [self::key($source) => $source->label()])
            ->union(collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $method) => [$method->value => $method->getLabel()]))
            ->all();
    }

    /** @param Builder<Expense> $query already limited to what the user may see */
    public static function filter(Builder $query, ?string $choice): Builder
    {
        return match (true) {
            blank($choice) => $query,
            str_starts_with($choice, self::PREFIX) => $query->where('payment_source_id', (int) substr($choice, strlen(self::PREFIX))),
            default => $query->where('payment_method', $choice),
        };
    }

    /** @return Collection<int, PaymentSource> */
    private static function sources(User $user, ?string $current): Collection
    {
        $id = str_starts_with((string) $current, self::PREFIX) ? (int) substr((string) $current, strlen(self::PREFIX)) : null;

        return PaymentSource::query()
            ->where(fn ($query) => $query->where('user_id', $user->getKey())->where('is_active', true))
            ->when($id, fn ($query) => $query->orWhere('id', $id))
            ->orderBy('method')->orderBy('name')->get();
    }
}
