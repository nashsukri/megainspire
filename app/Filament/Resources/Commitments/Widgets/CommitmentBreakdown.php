<?php

namespace App\Filament\Resources\Commitments\Widgets;

use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Modules\Expenses\Models\Commitment;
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
        $month = $this->getTablePageInstance()->selectedMonth();
        $listed = $this->getPageTableQuery()->get();
        $totals = fn (callable $label): Collection => $listed->groupBy($label)
            ->map(fn (Collection $group) => $group->sum(fn (Commitment $c) => $c->amountIn($month)))->sortDesc();

        return ['groups' => array_filter([
            'Per company' => in_array($this->activeTab, [null, 'all'], true) ? $totals(fn (Commitment $c) => $c->ledgerName()) : collect(),
            'By category' => $totals(fn (Commitment $c) => $c->category->getLabel()),
        ], fn (Collection $group) => $group->isNotEmpty())];
    }
}
