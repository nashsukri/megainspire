<?php

namespace App\Filament\Resources\Expenses\Widgets;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Modules\Expenses\Models\Expense;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/** Total of the expenses listed below it, and what the companies still owe for the open tab. */
class ExpenseTotals extends StatsOverviewWidget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    protected ?string $pollingInterval = null;

    protected int|string|array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return ListExpenses::class;
    }

    protected function getColumns(): int|array
    {
        return ['default' => 2];
    }

    protected function getStats(): array
    {
        $listed = $this->getPageTableQuery()->reorder();
        // Whatever the period: an old claim is still owed.
        $owed = $this->getTablePageInstance()->getTabs()[$this->activeTab ?? 'all']
            ->modifyQuery(ExpenseResource::getEloquentQuery())->awaitingReimbursement();

        return [
            Stat::make('Spent', Expense::money($listed->sum('amount')))
                ->description(trans_choice(':count expense|:count expenses', $listed->count())),
            Stat::make('To be paid back', Expense::money($owed->sum('amount')))
                ->description('All dates')
                ->url(ExpenseResource::getUrl('index', [
                    'tab' => $this->activeTab ?? 'all',
                    'filters' => ['period' => ['value' => 'all'], 'claim' => ['value' => 'owed']],
                ])),
        ];
    }
}
