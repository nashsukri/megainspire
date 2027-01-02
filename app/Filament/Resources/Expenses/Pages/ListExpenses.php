<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\Concerns\HasLedgerTabs;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Widgets\ExpenseBreakdown;
use App\Filament\Resources\Expenses\Widgets\ExpenseTotals;
use App\Modules\Expenses\Support\ExpenseCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListExpenses extends ListRecords
{
    use ExposesTableToWidgets, HasLedgerTabs;

    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add expense')->icon(Heroicon::OutlinedPlus)
                ->url(fn () => $this->addUrl())
                // Phones get the floating button instead (filament.expenses.add-button).
                ->extraAttributes(['class' => 'mi-expense-add-desktop']),
            Action::make('export')->label('Download CSV')->icon(Heroicon::OutlinedArrowDownTray)->color('gray')
                ->action(function () {
                    $query = $this->getFilteredSortedTableQuery();

                    return response()->streamDownload(
                        fn () => ExpenseCsv::write(fopen('php://output', 'w'), $query),
                        'expenses-'.today()->toDateString().'.csv',
                        ['Content-Type' => 'text/csv; charset=UTF-8'],
                    );
                }),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [ExpenseTotals::class];
    }

    protected function getFooterWidgets(): array
    {
        return [ExpenseBreakdown::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
