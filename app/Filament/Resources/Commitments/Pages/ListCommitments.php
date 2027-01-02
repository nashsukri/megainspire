<?php

namespace App\Filament\Resources\Commitments\Pages;

use App\Filament\Resources\Commitments\CommitmentResource;
use App\Filament\Resources\Commitments\Widgets\CommitmentBreakdown;
use App\Filament\Resources\Commitments\Widgets\CommitmentTotals;
use App\Filament\Resources\Commitments\Widgets\UpcomingBills;
use App\Filament\Resources\Expenses\Concerns\HasLedgerTabs;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Support\Ledgers;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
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
            CreateAction::make()->label('Add bill')->icon(Heroicon::OutlinedPlus)->url(fn () => $this->addUrl()),
            $this->remindersAction(),
            Action::make('previousMonth')->label(fn () => $this->selectedMonth()->subMonth()->format('M Y'))
                ->icon(Heroicon::OutlinedChevronLeft)->color('gray')
                ->url(fn () => $this->monthUrl($this->selectedMonth()->subMonth())),
            Action::make('nextMonth')->label(fn () => $this->selectedMonth()->addMonth()->format('M Y'))
                ->icon(Heroicon::OutlinedChevronRight)->iconPosition(IconPosition::After)->color('gray')
                ->url(fn () => $this->monthUrl($this->selectedMonth()->addMonth())),
        ];
    }

    /** Everybody sets their own reminders; they never change anybody else's. */
    private function remindersAction(): Action
    {
        $off = 'off';

        return Action::make('reminders')->icon(Heroicon::OutlinedBellAlert)->color('gray')
            ->label(fn () => auth()->user()->bill_reminder_days === null ? 'Reminders: off' : 'Reminders: on')
            ->modalHeading('Bill reminders')
            ->modalDescription(fn () => 'At most one email a day, to '.auth()->user()->email.', and a message under the bell.')
            ->modalSubmitActionLabel('Save')->modalWidth('md')
            ->fillForm(fn () => ['days' => (string) (auth()->user()->bill_reminder_days ?? $off)])
            ->schema([
                Radio::make('days')->label('Remind me')->required()
                    ->options(['7' => '7 days before', '3' => '3 days before', '1' => '1 day before', '0' => 'On the due day', $off => 'Never'])
                    ->helperText('Until the bill is paid, you also hear on the due day, the day after and then every Monday. Bills that come every 6 months or every year also get a reminder 30 days before.'),
            ])
            ->action(function (array $data) use ($off): void {
                auth()->user()->forceFill(['bill_reminder_days' => $data['days'] === $off ? null : (int) $data['days']])->save();
                Notification::make()->success()->title($data['days'] === $off ? 'Reminders are off' : 'Reminders are on')->send();
            });
    }

    protected function getHeaderWidgets(): array
    {
        return [CommitmentTotals::class];
    }

    protected function getFooterWidgets(): array
    {
        return [UpcomingBills::class, CommitmentBreakdown::class];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
