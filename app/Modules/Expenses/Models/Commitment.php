<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Expenses\Concerns\PaidWith;
use App\Modules\Expenses\Concerns\PersonalOrCompany;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Enums\SplitType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CommitmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A bill that returns every month, for one person, one company, or shared by two companies.
 * A month is paid when the expenses linked to it are complete (two when it was split in half).
 *
 * Amounts per payer are keyed by company ID, with PERSONAL for the owner.
 */
#[UseFactory(CommitmentFactory::class)]
class Commitment extends Model
{
    use HasFactory, PaidWith, PersonalOrCompany;

    public const PERSONAL = 0;

    protected $fillable = [
        'name', 'category', 'merchant', 'amount', 'every_months', 'due_day', 'payment_method', 'paid_personally', 'starts_on', 'ends_on', 'notes',
    ];

    protected $attributes = [
        'currency' => 'MYR', 'company_id' => null, 'split_company_id' => null, 'split_type' => null,
        'paid_personally' => false, 'ends_on' => null, 'every_months' => 1, 'payment_source_id' => null,
    ];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'payment_method' => PaymentMethod::class,
            'split_type' => SplitType::class,
            'paid_personally' => 'boolean',
            'amount' => 'decimal:2',
            'every_months' => BillFrequency::class,
            'due_day' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /** The second company that shares this commitment. */
    public function splitCompany(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'split_company_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** The user's personal commitments, plus those of companies they manage (both, when shared). */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $managed = Company::query()->forMember($user, CompanyRole::Manager)->select('companies.id');

        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $own) => $own->whereNull('commitments.company_id')->where('commitments.user_id', $user->getKey()))
            ->orWhere(fn (Builder $company) => $company->whereIn('commitments.company_id', $managed)
                ->where(fn (Builder $split) => $split->whereNull('split_company_id')->orWhereIn('split_company_id', $managed))));
    }

    /** Commitments that fall in the month; they stop when their companies are archived. */
    public function scopeActiveIn(Builder $query, CarbonInterface $month): void
    {
        $active = fn (Builder $company) => $company->where('is_active', true);

        $query->whereDate('starts_on', '<=', $month->endOfMonth())
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $month->startOfMonth()))
            ->where(fn (Builder $q) => $q->where('every_months', BillFrequency::Monthly)
                ->orWhere(fn (Builder $rare) => self::whereFallsIn($rare, $month->month)))
            ->where(fn (Builder $q) => $q->whereNull('commitments.company_id')
                ->orWhereHas('company', $active)->orWhereHas('splitCompany', $active));
    }

    /** Every frequency divides a year, so the calendar month of the first payment decides. */
    private static function whereFallsIn(Builder $query, int $month): void
    {
        foreach ([BillFrequency::Quarterly, BillFrequency::HalfYearly, BillFrequency::Yearly] as $frequency) {
            $query->orWhere(fn (Builder $q) => $q->where('every_months', $frequency)
                ->where(function (Builder $starts) use ($frequency, $month): void {
                    for ($start = ($month - 1) % $frequency->value + 1; $start <= 12; $start += $frequency->value) {
                        $starts->orWhereMonth('starts_on', $start);
                    }
                }));
        }
    }

    public function isManagedBy(User $user): bool
    {
        return $this->isPersonal()
            ? $this->user_id === $user->getKey()
            : $this->company->isManagedBy($user) && ($this->splitCompany === null || $this->splitCompany->isManagedBy($user));
    }

    public function isActiveIn(CarbonImmutable $month): bool
    {
        return $this->starts_on->lte($month->endOfMonth())
            && ($this->ends_on === null || $this->ends_on->gte($month->startOfMonth()))
            && $this->monthsSinceStart($month) % $this->every_months->value === 0;
    }

    /** Day 31 falls on the last day of a shorter month. */
    public function dueIn(CarbonImmutable $month): CarbonImmutable
    {
        return $month->startOfMonth()->setDay(min($this->due_day, $month->daysInMonth));
    }

    /** 1 for the first payment, 2 for the next one … */
    public function numberIn(CarbonImmutable $month): int
    {
        return intdiv($this->monthsSinceStart($month), $this->every_months->value) + 1;
    }

    private function monthsSinceStart(CarbonImmutable $month): int
    {
        return ($month->year - $this->starts_on->year) * 12 + $month->month - $this->starts_on->month;
    }

    /** How many payments there are in all, when the commitment has an end (instalments, contracts). */
    public function numberOfPayments(): ?int
    {
        return $this->ends_on === null ? null : $this->numberIn($this->ends_on->toImmutable());
    }

    /**
     * Who pays the month. When two companies take turns, the first one starts. If one of them has been
     * archived, the other pays everything.
     *
     * @return list<int>
     */
    public function payersIn(CarbonImmutable $month): array
    {
        if ($this->isPersonal()) {
            return [self::PERSONAL];
        }

        $payers = collect([$this->company, $this->splitCompany])->filter(fn (?Company $c) => $c?->is_active)
            ->map(fn (Company $c) => $c->getKey())->values()->all();

        return count($payers) === 2 && $this->split_type === SplitType::Turns
            ? [$payers[($this->numberIn($month) - 1) % 2]]
            : $payers;
    }

    /** @return Collection<int, Expense> */
    public function paymentsIn(CarbonImmutable $month): Collection
    {
        return $this->payments->filter(fn (Expense $expense) => (bool) $expense->commitment_month?->isSameMonth($month, true))->values();
    }

    /**
     * What is still to pay, per payer. A month paid in full stays paid, even if sharing is changed later.
     *
     * @return array<int, float>
     */
    public function unpaidIn(CarbonImmutable $month): array
    {
        $payments = $this->paymentsIn($month);
        if ($payments->isNotEmpty() && $payments->count() >= (int) $payments->first()->commitment_parts) {
            return [];
        }

        return array_diff_key(
            self::share((float) $this->amount, $this->payersIn($month)),
            $payments->keyBy(fn (Expense $expense) => $expense->company_id ?? self::PERSONAL)->all(),
        );
    }

    /**
     * What the month costs each payer: the real payments, or else the usual amount.
     *
     * @return array<int, float>
     */
    public function amountsIn(CarbonImmutable $month): array
    {
        $paid = $this->paymentsIn($month)->groupBy(fn (Expense $expense) => $expense->company_id ?? self::PERSONAL)
            ->map(fn ($expenses) => (float) $expenses->sum('amount'))->all();

        return $paid + $this->unpaidIn($month);
    }

    /** The cost of the month, for everybody or for one payer. */
    public function amountIn(CarbonImmutable $month, ?int $payer = null): float
    {
        $amounts = $this->amountsIn($month);

        return $payer === null ? array_sum($amounts) : $amounts[$payer] ?? 0.0;
    }

    public function statusIn(CarbonImmutable $month): CommitmentStatus
    {
        return match (true) {
            $this->unpaidIn($month) === [] => CommitmentStatus::Paid,
            $this->dueIn($month)->isBefore(today()) => CommitmentStatus::Overdue,
            default => CommitmentStatus::Due,
        };
    }

    /** The first month from now on that still has to be paid (by this payer). */
    public function nextUnpaidMonth(?int $payer = null): ?CarbonImmutable
    {
        $month = CarbonImmutable::today()->startOfMonth()->max($this->starts_on->toImmutable()->startOfMonth());
        // Three rounds: two for companies taking turns, and one for a payment made in advance.
        for ($i = 0; $i < 3 * $this->every_months->value; $i++, $month = $month->addMonth()) {
            $unpaid = $this->isActiveIn($month) ? $this->unpaidIn($month) : [];
            if ($payer === null ? $unpaid !== [] : isset($unpaid[$payer])) {
                return $month;
            }
        }

        return null;
    }

    /** @return list<CarbonImmutable> months before this one that were not paid (by this payer), oldest first */
    public function missedMonths(?int $payer = null): array
    {
        $missed = [];
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        for ($month = $this->starts_on->toImmutable()->startOfMonth(); $month->isBefore($thisMonth); $month = $month->addMonth()) {
            $unpaid = $this->isActiveIn($month) ? $this->unpaidIn($month) : [];
            if ($payer === null ? $unpaid !== [] : isset($unpaid[$payer])) {
                $missed[] = $month;
            }
        }

        return $missed;
    }

    /**
     * Divides an amount equally; a sen that cannot be divided goes to the first payer.
     *
     * @param  list<int>  $payers
     * @return array<int, float>
     */
    public static function share(float $amount, array $payers): array
    {
        $sen = (int) round($amount * 100);
        $count = count($payers);
        $shares = [];
        foreach ($payers as $i => $payer) {
            $shares[$payer] = (float) ((intdiv($sen, $count) + ($i < $sen % $count ? 1 : 0)) / 100);
        }

        return $shares;
    }
}
