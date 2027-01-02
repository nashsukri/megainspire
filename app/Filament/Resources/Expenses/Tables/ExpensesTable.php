<?php

namespace App\Filament\Resources\Expenses\Tables;

use App\Filament\Resources\Expenses\ExpenseActions;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\PaymentChoices;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Each expense is a two-line row (what and where on the left, amount on the right) that fits a phone. */
final class ExpensesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('spent_on')->orderByDesc('expenses.id'))
            ->recordUrl(fn (Expense $record) => ExpenseResource::getUrl('view', ['record' => $record]))
            ->searchPlaceholder('Search paid to or notes')
            ->emptyStateHeading('No expenses here')
            ->emptyStateDescription('Add one, or change the filters to look at another period.')
            ->columns([
                Split::make([
                    IconColumn::make('category')->grow(false)->color('primary')->extraAttributes(['class' => 'mi-tile-icon']),
                    Stack::make([
                        TextColumn::make('merchant')->weight(FontWeight::SemiBold)->searchable(['merchant', 'notes'])
                            ->state(fn (Expense $record) => $record->merchant ?: $record->category->getLabel()),
                        TextColumn::make('summary')->color('gray')->wrap()->state(fn (Expense $record) => self::summary($record)),
                        TextColumn::make('claim')->badge()
                            ->state(fn (Expense $record) => match (true) {
                                ! $record->paid_personally => null,
                                $record->reimbursed_on !== null => 'Paid back',
                                default => 'To be paid back',
                            })
                            ->color(fn (string $state) => $state === 'Paid back' ? 'success' : 'warning'),
                    ])->space(1),
                    TextColumn::make('amount')->alignment(Alignment::End)->weight(FontWeight::Bold)->grow(false)
                        ->formatStateUsing(fn (string $state) => Expense::money($state)),
                ]),
            ])
            ->filters([
                self::period(),
                SelectFilter::make('category')->options(ExpenseCategory::class)->multiple(),
                SelectFilter::make('paid_with')->label('Paid with')
                    ->options(fn () => PaymentChoices::filters(auth()->user()))
                    ->query(fn (Builder $query, array $data) => PaymentChoices::filter($query, $data['value'] ?? null)),
                SelectFilter::make('claim')->label('Own money')
                    ->options(['owed' => 'To be paid back', 'paid' => 'Paid back'])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        'owed' => $query->awaitingReimbursement(),
                        'paid' => $query->whereNotNull('reimbursed_on'),
                        default => $query,
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([RestoreAction::make()])
            ->checkIfRecordIsSelectableUsing(fn (Expense $record) => auth()->user()->can('reimburse', $record))
            ->toolbarActions([ExpenseActions::reimburseSelected()]);
    }

    private static function summary(Expense $record): string
    {
        return collect([
            $record->spent_on->format('j M Y'),
            $record->merchant ? $record->category->getLabel() : null,
            $record->ledgerName(),
            $record->paymentSource?->label(),
            $record->user_id === auth()->id() ? null : $record->user?->name,
            $record->receipt_path ? 'Receipt' : null,
        ])->filter()->implode(' · ');
    }

    private static function period(): Filter
    {
        $periods = [
            'this_month' => 'This month', 'last_month' => 'Last month', 'this_year' => 'This year',
            'last_year' => 'Last year', 'all' => 'All time', 'custom' => 'Choose dates',
        ];

        return Filter::make('period')
            ->schema([
                Select::make('value')->label('Period')->options($periods)
                    ->default('this_month')->selectablePlaceholder(false)->live(),
                DatePicker::make('from')->visible(fn ($get) => $get('value') === 'custom'),
                DatePicker::make('until')->visible(fn ($get) => $get('value') === 'custom'),
            ])
            ->query(function (Builder $query, array $data): void {
                [$from, $until] = match ($data['value'] ?? 'all') {
                    'this_month' => [today()->startOfMonth(), today()->endOfMonth()],
                    'last_month' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
                    'this_year' => [today()->startOfYear(), today()->endOfYear()],
                    'last_year' => [today()->subYearNoOverflow()->startOfYear(), today()->subYearNoOverflow()->endOfYear()],
                    'custom' => [$data['from'] ?? null, $data['until'] ?? null],
                    default => [null, null],
                };
                $query
                    ->when($from, fn (Builder $q) => $q->whereDate('spent_on', '>=', $from))
                    ->when($until, fn (Builder $q) => $q->whereDate('spent_on', '<=', $until));
            })
            ->indicateUsing(fn (array $data) => match ($data['value'] ?? 'all') {
                'all' => null,
                'custom' => trim(($data['from'] ?? null ? 'From '.$data['from'] : '').($data['until'] ?? null ? ' until '.$data['until'] : '')) ?: null,
                default => $periods[$data['value']] ?? null,
            });
    }
}
