<?php

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Widgets\CommitmentBreakdown;
use App\Filament\Resources\Commitments\Widgets\CommitmentTotals;
use App\Filament\Resources\Expenses\Concerns\HasLedgerTabs;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Support\Ledgers;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Enums\IconPosition;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ListCommitments extends ListRecords
{
    use ExposesTableToWidgets {
        getWidgetData as getTableWidgetData;
    }
    use HasLedgerTabs;

    protected static string $resource = CommitmentResource::class;

    /** Month on screen, as YYYY-MM; empty for this month. */
    #[Url]
    public string $month = '';

    public function selectedMonth(): CarbonImmutable
    {
        return preg_match('/^20\d\d-(0[1-9]|1[0-2])$/', $this->month)
            ? CarbonImmutable::parse($this->month.'-01')
            : CarbonImmutable::today()->startOfMonth();
    }

    /** Whose share is on screen: a company ID, Commitment::PERSONAL, or null for everybody. */
    public function selectedPayer(): ?int
    {
        return match ($this->activeTab) {
            null, '', 'all' => null,
            Ledgers::PERSONAL => Commitment::PERSONAL,
            default => (int) str_replace('company-', '', $this->activeTab),
        };
    }

    /** A company's tab lists what it pays in this month: also shared bills, but not another company's turn. */
    protected function limitToCompany(Builder $query, int $id): Builder
    {
        $month = $this->selectedMonth();

        return $query->whereKey(CommitmentResource::getEloquentQuery()->activeIn($month)->with('payments')->get()
            ->filter(fn (Commitment $commitment) => array_key_exists($id, $commitment->amountsIn($month)))
            ->modelKeys());
    }

    public function monthUrl(CarbonImmutable $month): string
    {
        return CommitmentResource::getUrl('index', ['month' => $month->format('Y-m'), 'tab' => $this->activeTab ?? 'all']);
    }

    public function getWidgetData(): array
    {
        return ['month' => $this->month] + $this->getTableWidgetData();
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Add commitment')->icon(Heroicon::OutlinedPlus)->url(fn () => $this->addUrl())
                // Phones get the floating button instead (filament.expenses.add-button).
                ->extraAttributes(['class' => 'mi-expense-add-desktop']),
            Action::make('previousMonth')->label(fn () => $this->selectedMonth()->subMonth()->format('M Y'))
                ->icon(Heroicon::OutlinedChevronLeft)->color('gray')
                ->url(fn () => $this->monthUrl($this->selectedMonth()->subMonth())),
            Action::make('nextMonth')->label(fn () => $this->selectedMonth()->addMonth()->format('M Y'))
                ->icon(Heroicon::OutlinedChevronRight)->iconPosition(IconPosition::After)->color('gray')
                ->url(fn () => $this->monthUrl($this->selectedMonth()->addMonth())),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [CommitmentTotals::class];
    }

    protected function getFooterWidgets(): array
    {
        return [CommitmentBreakdown::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
