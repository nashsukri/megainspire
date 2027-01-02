<?php

namespace App\Filament\Resources\Commitments\Widgets;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Models\Commitment;
use Filament\Widgets\Concerns\InteractsWithPageTable;
use Filament\Widgets\Widget;
use Livewire\Attributes\Reactive;

/** When the bills that do not come every month are due next; the month view shows them only in their own month. */
class UpcomingBills extends Widget
{
    use InteractsWithPageTable;

    protected static bool $isDiscovered = false;

    #[Reactive]
    public string $month = '';

    protected string $view = 'filament.expenses.upcoming';

    protected int|string|array $columnSpan = 'full';

    protected function getTablePage(): string
    {
        return ListCommitments::class;
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $page = $this->getTablePageInstance();
        $payer = $page->selectedPayer();

        return ['bills' => CommitmentResource::getEloquentQuery()->where('every_months', '>', BillFrequency::Monthly)->with('payments')->get()
            ->map(fn (Commitment $commitment) => [$commitment, $commitment->nextUnpaidMonth($payer)])
            ->filter(fn (array $bill) => $bill[1] !== null)
            ->map(fn (array $bill) => [
                'key' => $bill[0]->getKey(),
                'name' => $bill[0]->name,
                'frequency' => $bill[0]->every_months->getLabel(),
                'due' => $bill[0]->dueIn($bill[1]),
                'amount' => $bill[0]->amountIn($bill[1], $payer),
                'url' => $page->monthUrl($bill[1]),
            ])
            ->sortBy('due')->values()];
    }
}
