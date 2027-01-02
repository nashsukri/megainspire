<?php

namespace App\Modules\Expenses\Support;

use App\Models\User;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Models\Commitment;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** One month of a commitment that still has to be paid, as shown in a reminder. */
final readonly class UnpaidBill
{
    public function __construct(
        public string $name,
        public string $payers,
        public float $amount,
        public CarbonImmutable $due,
        public bool $earlyNotice = false,
    ) {}

    /** 0 on the due day, negative before it, positive when overdue. */
    public function daysLate(): int
    {
        return (int) round($this->due->diffInDays(CarbonImmutable::today()));
    }

    public function isOverdue(): bool
    {
        return $this->daysLate() > 0;
    }

    /** Days on which a bill is worth an email: some days ahead (and 30 when it is rare), the due day, the day after, then Mondays. */
    public function needsReminder(int $daysAhead): bool
    {
        $late = $this->daysLate();

        return $late === -$daysAhead || ($this->earlyNotice && $late === -BillFrequency::EARLY_NOTICE) || $late === 0 || $late === 1 || ($late > 1 && CarbonImmutable::today()->isMonday());
    }

    /**
     * The user's own bills and those of companies they manage: overdue, or due within the days they chose (30 when they are rare).
     *
     * @return Collection<int, self> oldest first
     */
    public static function for(User $user): Collection
    {
        if ($user->bill_reminder_days === null || ! $user->is_active || ! $user->can('viewAny', Commitment::class)) {
            return collect();
        }

        $today = CarbonImmutable::today();
        $until = fn (Commitment $commitment) => $today->addDays($commitment->every_months->hasEarlyNotice()
            ? max($user->bill_reminder_days, BillFrequency::EARLY_NOTICE)
            : $user->bill_reminder_days);

        return Commitment::query()->visibleTo($user)->with(['payments', 'company', 'splitCompany'])->get()
            ->flatMap(fn (Commitment $commitment) => collect($commitment->missedMonths())
                // 30 days after 31 January is in March.
                ->push(...array_map($today->startOfMonth()->addMonths(...), [0, 1, 2]))
                ->filter(fn (CarbonImmutable $month) => $commitment->isActiveIn($month)
                    && $commitment->dueIn($month)->lte($until($commitment))
                    && $commitment->unpaidIn($month) !== [])
                ->map(fn (CarbonImmutable $month) => self::from($commitment, $month)))
            ->sortBy(fn (self $bill) => $bill->due->format('Y-m-d').$bill->name)
            ->values();
    }

    private static function from(Commitment $commitment, CarbonImmutable $month): self
    {
        $unpaid = $commitment->unpaidIn($month);
        $names = collect([$commitment->company, $commitment->splitCompany])->filter()->pluck('name', 'id')
            ->put(Commitment::PERSONAL, 'Personal');

        return new self(
            $commitment->name,
            collect($unpaid)->keys()->map(fn (int $payer) => $names[$payer])->implode(' and '),
            array_sum($unpaid),
            $commitment->dueIn($month),
            $commitment->every_months->hasEarlyNotice(),
        );
    }
}
