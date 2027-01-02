<?php

namespace App\Filament\Resources\Commitments\Widgets;

use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Company;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\Widget;
use Illuminate\Support\Collection;
use Livewire\Attributes\Reactive;

/** The listed month per company, and per category. */
class CommitmentBreakdown extends Widget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    #[Reactive]
    public string $month = '';

    protected string $view = 'filament.expenses.breakdown';

    protected int|string|array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return ListCommitments::class;
    }

    protected function getTablePageMountParameters(): array
    {
        return ['month' => $this->month];
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $page = $this->getTablePageInstance();
        $month = $page->selectedMonth();
        $listed = $this->getPageTableQuery()->get();

        $perCompany = [];
        foreach ($page->selectedPayer() === null ? $listed : [] as $commitment) {
            foreach ($commitment->amountsIn($month) as $payer => $amount) {
                $perCompany[$payer] = ($perCompany[$payer] ?? 0) + $amount;
            }
        }
        $names = Company::query()->whereKey(array_keys($perCompany))->pluck('name', 'id');

        return ['groups' => array_filter([
            'Per company' => collect($perCompany)->sortDesc()->mapWithKeys(fn (float $total, int $id) => [$names[$id] ?? 'Personal' => $total]),
            'By category' => $listed->groupBy(fn (Commitment $c) => $c->category->getLabel())
                ->map(fn (Collection $group) => $group->sum(fn (Commitment $c) => $c->amountIn($month, $page->selectedPayer())))->sortDesc(),
        ], fn (Collection $group) => $group->isNotEmpty())];
    }
}
