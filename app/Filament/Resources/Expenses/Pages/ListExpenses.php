<?php

namespace App\Filament\Resources\Expenses\Pages;

use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Widgets\ExpenseBreakdown;
use App\Filament\Resources\Expenses\Widgets\ExpenseTotals;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Models\Company;
use App\Modules\Expenses\Support\ExpenseCsv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

class ListExpenses extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = ExpenseResource::class;

    /** One tab for personal expenses and one per company the user belongs to. */
    public function getTabs(): array
    {
        $companies = once(fn () => Company::query()->forMember(auth()->user())->orderBy('name')->pluck('name', 'id'));

        return [
            'all' => Tab::make('All'),
            SaveExpense::PERSONAL => Tab::make('Personal')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNull('company_id')),
        ] + $companies->mapWithKeys(fn (string $name, int $id) => [
            "company-$id" => Tab::make($name)->modifyQueryUsing(fn (Builder $query) => $query->where('company_id', $id)),
        ])->all();
    }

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

    /** A new expense starts on the tab it was added from. */
    public function addUrl(): string
    {
        $ledger = str_replace('company-', '', (string) $this->activeTab);

        return ExpenseResource::getUrl('create', $ledger === 'all' || $ledger === '' ? [] : ['ledger' => $ledger]);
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
