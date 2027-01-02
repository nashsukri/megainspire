<?php

namespace App\Filament\Resources\Commitments\Widgets;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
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
        $listed = $this->getPageTableQuery()->get();
        $unpaid = $listed->filter(fn (Commitment $c) => $c->statusIn($month) !== CommitmentStatus::Paid);
        $sum = fn ($commitments) => $commitments->sum(fn (Commitment $c) => $c->amountIn($month));
        $overdue = $unpaid->filter(fn (Commitment $c) => $c->statusIn($month) === CommitmentStatus::Overdue)->count();

        $stats = [
            Stat::make('Total for '.$month->format('F'), Expense::money($sum($listed)))
                ->description(Expense::money($sum($listed) - $sum($unpaid)).' paid'),
            Stat::make('Still to pay', Expense::money($sum($unpaid)))
                ->description($overdue > 0 ? "$overdue overdue" : trans_choice(':count bill|:count bills', $unpaid->count()))
                ->color($overdue > 0 ? 'danger' : 'gray'),
        ];

        $missed = $page->getTabs()[$this->activeTab ?? 'all']->modifyQuery(CommitmentResource::getEloquentQuery())
            ->with('payments')->get()
            ->filter(fn (Commitment $c) => $c->isPersonal() || $c->company->is_active)
            ->flatMap(fn (Commitment $c) => $c->missedMonths())->sort();
        if ($missed->isNotEmpty()) {
            $stats[] = Stat::make('Unpaid from earlier months', trans_choice(':count bill|:count bills', $missed->count()))
                ->description('Oldest: '.$missed->first()->format('F Y'))->color('danger')
                ->url($page->monthUrl($missed->first()));
        }

        return $stats;
    }
}
