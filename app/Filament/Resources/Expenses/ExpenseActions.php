<?php

namespace App\Filament\Resources\Expenses;

use App\Filament\Resources\Expenses\Pages\ListExpenses;
use App\Modules\Expenses\Actions\RecordReimbursement;
use App\Modules\Expenses\Models\Expense;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\DatePicker;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Company managers record that somebody was paid back. */
final class ExpenseActions
{
    public static function reimburse(): Action
    {
        return Action::make('reimburse')->label('Mark as paid back')->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->modalDescription(fn (Expense $record) => Expense::money($record->amount).' to '.$record->user?->name)
            ->schema([self::paidOn()])
            ->visible(fn (Expense $record) => auth()->user()->can('reimburse', $record))
            ->action(fn (Expense $record, array $data) => app(RecordReimbursement::class)
                ->handle($record, auth()->user(), Carbon::parse($data['paid_on'])))
            ->successNotificationTitle('Marked as paid back');
    }

    public static function undoReimbursement(): Action
    {
        return Action::make('undoReimbursement')->label('Undo paid back')->icon(Heroicon::OutlinedArrowUturnLeft)->color('gray')
            ->requiresConfirmation()
            ->visible(fn (Expense $record) => auth()->user()->can('undoReimbursement', $record))
            ->action(fn (Expense $record) => app(RecordReimbursement::class)->undo($record, auth()->user()));
    }

    public static function reimburseSelected(): BulkAction
    {
        return BulkAction::make('reimburseSelected')->label('Mark as paid back')->icon(Heroicon::OutlinedCheckCircle)->color('success')
            ->schema([self::paidOn()])
            // Only while listing what is owed, so that the everyday list has no checkboxes.
            ->visible(fn (ListExpenses $livewire) => ($livewire->tableFilters['claim']['value'] ?? null) === 'owed'
                && ExpenseResource::managesCompanies())
            ->action(fn (Collection $records, array $data) => DB::transaction(fn () => $records->each(
                fn (Expense $record) => app(RecordReimbursement::class)->handle($record, auth()->user(), Carbon::parse($data['paid_on'])),
            )))
            ->deselectRecordsAfterCompletion()
            ->successNotificationTitle('Marked as paid back');
    }

    private static function paidOn(): DatePicker
    {
        return DatePicker::make('paid_on')->label('Paid back on')->required()->default(today())->maxDate(fn () => today());
    }
}
