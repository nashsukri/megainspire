<?php

namespace App\Filament\Resources\Commitments\Widgets;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Livewire\Attributes\Reactive;

/** What the listed month costs, what is left to pay, and older months that were never paid. */
class CommitmentTotals extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    #[Reactive]
    public string $month = '';

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return ListCommitments::class;
    }

    protected function getTablePageMountParameters(): array
    {
        return ['month' => $this->month];
    }

    protected function getColumns(): int|array
    {
        return ['default' => 2];
    }

    protected function getStats(): array
    {
        $page = $this->getTablePageInstance();
        $month = $page->selectedMonth();
        $payer = $page->selectedPayer();
        $listed = $this->getPageTableQuery()->get();
        $unpaid = $listed->filter(fn (Commitment $c) => self::unpaid($c, $month, $payer) > 0);
        $total = $listed->sum(fn (Commitment $c) => $c->amountIn($month, $payer));
        $open = $unpaid->sum(fn (Commitment $c) => self::unpaid($c, $month, $payer));
        $overdue = $unpaid->filter(fn (Commitment $c) => $c->statusIn($month) === CommitmentStatus::Overdue)->count();

        $stats = [
            Stat::make('Total for '.$month->format('F'), Expense::money($total))
                ->description(Expense::money($total - $open).' paid'),
            Stat::make('Still to pay', Expense::money($open))
                ->description($overdue > 0 ? "$overdue overdue" : trans_choice(':count bill|:count bills', $unpaid->count()))
                ->color($overdue > 0 ? 'danger' : 'gray'),
        ];

        $missed = CommitmentResource::getEloquentQuery()->with('payments')->get()
            ->flatMap(fn (Commitment $c) => $c->missedMonths($payer))->sort();
        if ($missed->isNotEmpty()) {
            $stats[] = Stat::make('Unpaid from earlier months', trans_choice(':count bill|:count bills', $missed->count()))
                ->description('Oldest: '.$missed->first()->format('F Y'))->color('danger')
                ->url($page->monthUrl($missed->first()));
        }

        return $stats;
    }

    private static function unpaid(Commitment $commitment, CarbonImmutable $month, ?int $payer): float
    {
        $unpaid = $commitment->unpaidIn($month);

        return $payer === null ? array_sum($unpaid) : $unpaid[$payer] ?? 0.0;
    }
}
