<?php

namespace App\Filament\Resources\Expenses\Widgets;

use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Company;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;

/** Where the listed expenses went: by category, and by personal/company on the "All" tab. */
class ExpenseBreakdown extends Widget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    protected string $view = 'filament.expenses.breakdown';

    protected int|string|array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return ListExpenses::class;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $companies = Company::query()->pluck('name', 'id');

        return ['groups' => array_filter([
            'By category' => $this->totals('category')
                ->mapWithKeys(fn ($total, string $value) => [ExpenseCategory::from($value)->getLabel() => $total]),
            'Personal and companies' => in_array($this->activeTab, [null, 'all'], true)
                ? $this->totals('company_id')->mapWithKeys(fn ($total, $id) => [$companies[$id] ?? 'Personal' => $total])
                : collect(),
        ], fn (Collection $totals) => $totals->isNotEmpty())];
    }

    /** @return Collection<array-key, string> largest first */
    private function totals(string $column): Collection
    {
        return $this->getPageTableQuery()->reorder()->toBase()
            ->select($column)->selectRaw('SUM(amount) AS total')->groupBy($column)->orderByDesc('total')
            ->pluck('total', $column);
    }
}
