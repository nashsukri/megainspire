<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Expenses\Concerns\PersonalOrCompany;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CommitmentFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A bill that returns every month. A month is paid when an expense is linked to it. */
#[UseFactory(CommitmentFactory::class)]
class Commitment extends Model
{
    use HasFactory, PersonalOrCompany;

    protected $fillable = [
        'name', 'category', 'merchant', 'amount', 'due_day', 'payment_method', 'starts_on', 'ends_on', 'notes',
    ];

    protected $attributes = ['currency' => 'MYR', 'company_id' => null, 'ends_on' => null];

    protected function casts(): array
    {
        return [
            'category' => ExpenseCategory::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'due_day' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    /** The user's personal commitments, plus those of the companies they manage. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->where(fn (Builder $own) => $own->whereNull('commitments.company_id')->where('commitments.user_id', $user->getKey()))
            ->orWhereIn('commitments.company_id', Company::query()->forMember($user, CompanyRole::Manager)->select('companies.id')));
    }

    /** Commitments that fall in the month; those of archived companies have stopped. */
    public function scopeActiveIn(Builder $query, CarbonInterface $month): void
    {
        $query->whereDate('starts_on', '<=', $month->endOfMonth())
            ->where(fn (Builder $q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $month->startOfMonth()))
            ->where(fn (Builder $q) => $q->whereNull('commitments.company_id')
                ->orWhereHas('company', fn (Builder $company) => $company->where('is_active', true)));
    }

    public function isActiveIn(CarbonImmutable $month): bool
    {
        return $this->starts_on->lte($month->endOfMonth())
            && ($this->ends_on === null || $this->ends_on->gte($month->startOfMonth()));
    }

    /** Day 31 falls on the last day of a shorter month. */
    public function dueIn(CarbonImmutable $month): CarbonImmutable
    {
        return $month->startOfMonth()->setDay(min($this->due_day, $month->daysInMonth));
    }

    public function paymentFor(CarbonImmutable $month): ?Expense
    {
        return $this->payments->first(fn (Expense $expense) => $expense->commitment_month?->isSameMonth($month, true));
    }

    public function statusIn(CarbonImmutable $month): CommitmentStatus
    {
        return match (true) {
            $this->paymentFor($month) !== null => CommitmentStatus::Paid,
            $this->dueIn($month)->isBefore(today()) => CommitmentStatus::Overdue,
            default => CommitmentStatus::Due,
        };
    }

    /** What was really paid for the month, or else the usual amount. */
    public function amountIn(CarbonImmutable $month): float
    {
        return (float) ($this->paymentFor($month)?->amount ?? $this->amount);
    }

    /** @return list<CarbonImmutable> months before this one that were never paid, oldest first */
    public function missedMonths(): array
    {
        $missed = [];
        $thisMonth = CarbonImmutable::today()->startOfMonth();
        for ($month = $this->starts_on->toImmutable()->startOfMonth(); $month->isBefore($thisMonth); $month = $month->addMonth()) {
            if ($this->isActiveIn($month) && $this->paymentFor($month) === null) {
                $missed[] = $month;
            }
        }

        return $missed;
    }
}
