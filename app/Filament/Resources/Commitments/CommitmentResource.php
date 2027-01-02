<?php

namespace App\Filament\Resources\Commitments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Commitments\Pages\CreateCommitment;
use App\Filament\Resources\Commitments\Pages\EditCommitment;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Schemas\ExpenseForm;
use App\Modules\Expenses\Actions\PayCommitment;
use App\Modules\Expenses\Enums\BillFrequency;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Enums\SplitType;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\Ledgers;
use App\Modules\Expenses\Support\PaymentChoices;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Bills that return every month, 3 months, 6 months or year, per company and personal, with what is paid, due and overdue. */
class CommitmentResource extends BaseResource
{
    protected static ?string $model = Commitment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Expenses';

    protected static ?string $modelLabel = 'bill';

    protected static ?string $pluralModelLabel = 'bills & commitments';

    protected static ?int $navigationSort = 15;

    /** Unpaid bills of this month that are overdue or due within three days. */
    public static function getNavigationBadge(): ?string
    {
        $month = CarbonImmutable::today()->startOfMonth();
        $count = static::getEloquentQuery()->activeIn($month)->with('payments')->get()
            ->filter(fn (Commitment $commitment) => $commitment->statusIn($month) !== CommitmentStatus::Paid
                && $commitment->dueIn($month)->lte(today()->addDays(3)))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Overdue or due soon';
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with(['company.members', 'splitCompany.members', 'paymentSource']);
    }

    public static function form(Schema $schema): Schema
    {
        $isCompany = ExpenseForm::isCompany(...);

        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                ToggleButtons::make('ledger')->label('Whose bill is it?')->inline()->required()->live()->columnSpanFull()
                    ->options(fn (?Commitment $record) => Ledgers::options(auth()->user(), CompanyRole::Manager, $record?->company_id))
                    ->icons(ExpenseForm::ledgerIcons(...))
                    ->afterStateUpdated(function (Get $get, Set $set) use ($isCompany): void {
                        if (! array_key_exists((string) $get('category'), ExpenseCategory::options($isCompany($get)))) {
                            $set('category', null);
                        }
                        if ($get('split_company_id') === $get('ledger')) {
                            $set('split_company_id', null);
                        }
                    }),
                Select::make('split_company_id')->label('Share with another company')->placeholder('Not shared')->live()
                    ->options(fn (Get $get, ?Commitment $record) => array_diff_key(
                        Ledgers::options(auth()->user(), CompanyRole::Manager, $record?->split_company_id),
                        [Ledgers::PERSONAL => true, (string) $get('ledger') => true],
                    ))
                    ->visible($isCompany),
                ToggleButtons::make('split_type')->label('How do they share it?')->inline()->required()
                    ->options(SplitType::class)->default(SplitType::Half)
                    ->helperText('Taking turns starts with the company chosen at the top.')
                    ->visible(fn (Get $get) => $isCompany($get) && filled($get('split_company_id'))),
                TextInput::make('name')->required()->maxLength(120)->placeholder('Electricity')
                    ->datalist(['Electricity', 'Water', 'Premises rental', 'Telephone', 'Internet', 'Insurance', 'SPayLater', 'Salaries', 'Vehicle loan', 'Software subscription', 'Road tax', 'SSM renewal', 'Domain renewal', 'Business licence']),
                ExpenseForm::category(),
                ExpenseForm::amount()->label('Usual amount')
                    ->helperText('If it changes, enter a typical amount. You enter the real one when you pay.'),
                ToggleButtons::make('every_months')->label('How often?')->inline()->required()->live()
                    ->options(BillFrequency::class)->default(BillFrequency::Monthly)
                    ->afterStateUpdated(fn (Get $get, Set $set) => filled($get('months')) ? self::setEnd($get, $set) : null),
                Select::make('due_day')->label('Due every month on day')->required()->default(1)
                    ->visible(fn (Get $get) => self::frequency($get) === BillFrequency::Monthly)
                    ->options(array_combine(range(1, 31), range(1, 31)))
                    ->helperText('Day 31 means the last day in shorter months.'),
                TextInput::make('merchant')->label('Paid to')->maxLength(160)->placeholder('Landlord, utility or telephone company'),
                ExpenseForm::paidWith()->label('Usually paid with')->default(fn () => PaymentChoices::usual(PaymentMethod::BankTransfer, auth()->user())),
                Toggle::make('paid_personally')->label('I pay this with my own money')->inline(false)
                    ->helperText('For example your own SPayLater account. The company then owes you every payment.')
                    ->visible($isCompany),
                DatePicker::make('starts_on')->label('First payment')->required()
                    ->helperText(fn (Get $get, ?Commitment $record) => self::frequency($get) === BillFrequency::Monthly ? null
                        : ($record ? 'It' : 'Enter the next due date. It then').' returns '.mb_strtolower(self::frequency($get)->getLabel()).'.')
                    ->default(fn () => today()->startOfMonth())
                    ->live(onBlur: true)->afterStateUpdated(self::setEnd(...)),
                TextInput::make('months')->label('Number of payments')->integer()->minValue(1)->maxValue(600)
                    ->inputMode('numeric')->placeholder('No end')->dehydrated(false)
                    ->formatStateUsing(fn (?Commitment $record) => $record?->numberOfPayments())
                    ->live(onBlur: true)->afterStateUpdated(self::setEnd(...))
                    ->helperText('For instalments such as SPayLater: 3, 6, 12 … Leave empty for bills without an end.'),
                DatePicker::make('ends_on')->label('Ends')->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set) => $set('months', self::paymentsBetween($get('starts_on'), $get('ends_on'), self::frequency($get))))
                    ->afterOrEqual('starts_on')
                    ->helperText('Leave empty if there is no end date. Set it when a contract or loan finishes.'),
                Textarea::make('notes')->rows(2)->maxLength(2000)->columnSpanFull()->placeholder('Account or contract number'),
            ]),
        ]);
    }

    /** The last payment follows from the first one and the number of payments. */
    private static function setEnd(Get $get, Set $set): void
    {
        $months = (int) $get('months');
        if (filled($get('starts_on'))) {
            $set('ends_on', $months >= 1 && $months <= 600
                ? CarbonImmutable::parse($get('starts_on'))->startOfMonth()->addMonths(($months - 1) * self::frequency($get)->value)->endOfMonth()->toDateString()
                : null);
        }
    }

    private static function frequency(Get $get): BillFrequency
    {
        $value = $get('every_months');

        return $value instanceof BillFrequency ? $value : BillFrequency::tryFrom((int) $value) ?? BillFrequency::Monthly;
    }

    /** The month where a bill just saved can be seen: a yearly one is not in this month's list. */
    public static function savedUrl(Commitment $commitment): string
    {
        $month = $commitment->nextUnpaidMonth();

        return self::getUrl('index', $month === null || $month->isCurrentMonth() ? [] : ['month' => $month->format('Y-m')]);
    }

    private static function paymentsBetween(?string $start, ?string $end, BillFrequency $frequency): ?int
    {
        return blank($start) || blank($end) || $end < $start ? null
            : (new Commitment)->forceFill(['starts_on' => $start, 'ends_on' => $end, 'every_months' => $frequency])->numberOfPayments();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->heading(fn (ListCommitments $livewire) => $livewire->selectedMonth()->format('F Y'))
            ->modifyQueryUsing(fn (Builder $query, ListCommitments $livewire) => $query
                ->activeIn($livewire->selectedMonth())
                ->with(['payments' => fn ($payments) => $payments->whereDate('commitment_month', $livewire->selectedMonth())]))
            ->defaultSort(fn (Builder $query) => $query->orderBy('due_day')->orderBy('name')->orderBy('id'))
            ->paginated(false)
            ->emptyStateHeading('No bills in this month')
            ->emptyStateDescription('Add rent, electricity, telephone insurance and other bills that return.')
            ->columns([
                Split::make([
                    IconColumn::make('category')->grow(false)->color('primary')->extraAttributes(['class' => 'mi-tile-icon']),
                    Stack::make([
                        TextColumn::make('name')->weight(FontWeight::SemiBold)->searchable(['name', 'merchant']),
                        TextColumn::make('summary')->color('gray')->wrap()
                            ->state(fn (Commitment $record, ListCommitments $livewire) => self::summary($record, $livewire->selectedMonth())),
                        TextColumn::make('status')->badge()
                            ->state(fn (Commitment $record, ListCommitments $livewire) => self::statusLabel($record, $livewire->selectedMonth()))
                            ->color(fn (Commitment $record, ListCommitments $livewire) => match ($record->statusIn($livewire->selectedMonth())) {
                                CommitmentStatus::Paid => 'success',
                                CommitmentStatus::Overdue => 'danger',
                                CommitmentStatus::Due => 'warning',
                            }),
                    ])->space(1),
                    TextColumn::make('amount')->alignment(Alignment::End)->weight(FontWeight::Bold)->grow(false)
                        ->state(fn (Commitment $record, ListCommitments $livewire) => Expense::money($record->amountIn($livewire->selectedMonth(), $livewire->selectedPayer()))),
                ]),
            ])
            ->recordActions([self::payAction(), self::paymentAction(0), self::paymentAction(1)]);
    }

    private static function summary(Commitment $record, CarbonImmutable $month): string
    {
        $names = [Commitment::PERSONAL => 'Personal', $record->company_id => $record->company?->name, $record->split_company_id => $record->splitCompany?->name];
        $payers = array_keys($record->amountsIn($month));
        $total = $record->numberOfPayments();

        return collect([
            'Due '.$record->dueIn($month)->format('j M'),
            $record->every_months === BillFrequency::Monthly ? null : $record->every_months->getLabel(),
            $total ? "Payment {$record->numberIn($month)} of $total" : null,
            implode(' + ', array_map(fn (int $id) => $names[$id] ?? 'Other company', $payers))
                .(count($payers) > 1 ? ' (half each)' : ($record->split_type === SplitType::Turns ? ' (its turn)' : '')),
            $record->merchant,
        ])->filter()->implode(' · ');
    }

    private static function statusLabel(Commitment $record, CarbonImmutable $month): string
    {
        return match ($record->statusIn($month)) {
            CommitmentStatus::Paid => 'Paid '.$record->paymentsIn($month)->last()?->spent_on->format('j M'),
            CommitmentStatus::Overdue => 'Overdue',
            CommitmentStatus::Due => match ($days = (int) today()->diffInDays($record->dueIn($month))) {
                0 => 'Due today',
                1 => 'Due tomorrow',
                default => $days <= 31 ? "Due in $days days" : 'Not due yet',
            },
        };
    }

    private static function payAction(): Action
    {
        return Action::make('pay')->label('Pay')->button()->icon(Heroicon::OutlinedBanknotes)
            ->visible(fn (Commitment $record, ListCommitments $livewire) => $record->statusIn($livewire->selectedMonth()) !== CommitmentStatus::Paid
                && auth()->user()->can('pay', $record))
            ->modalHeading(fn (Commitment $record, ListCommitments $livewire) => $record->name.', '.$livewire->selectedMonth()->format('F Y'))
            ->modalDescription(fn (Commitment $record, ListCommitments $livewire) => count($record->unpaidIn($livewire->selectedMonth())) > 1
                ? "Enter the full amount. Half is saved for {$record->company->name} and half for {$record->splitCompany->name}."
                : 'Saves the payment in your expenses.')
            ->modalSubmitActionLabel('Save payment')
            ->fillForm(fn (Commitment $record, ListCommitments $livewire) => [
                'amount' => number_format(array_sum($record->unpaidIn($livewire->selectedMonth())), 2, '.', ''),
                'paid_personally' => $record->paid_personally, 'spent_on' => today()->toDateString(), 'payment_method' => PaymentChoices::forPaying($record, auth()->user()),
            ])
            ->schema([
                ExpenseForm::amount()->label('Amount paid'),
                DatePicker::make('spent_on')->label('Paid on')->required()->maxDate(fn () => today()->addDay()),
                ExpenseForm::paidWith(fn (Commitment $record) => PaymentChoices::forPaying($record, auth()->user())),
                Toggle::make('paid_personally')->label('I used my own money')->helperText('The company still has to pay this back.')
                    ->visible(fn (Commitment $record) => ! $record->isPersonal()),
                ExpenseForm::receipt(),
                Hidden::make('receipt_name'),
            ])
            ->action(fn (Commitment $record, array $data, ListCommitments $livewire) => app(PayCommitment::class)
                ->handle($record, $livewire->selectedMonth(), $data, auth()->user()))
            ->successNotificationTitle('Payment saved');
    }

    /** Links to the expense; a bill split in half has two, and a company's tab shows only its own. */
    private static function paymentAction(int $index): Action
    {
        $payment = fn (Commitment $record, ListCommitments $livewire): ?Expense => $record->paymentsIn($livewire->selectedMonth())
            ->filter(fn (Expense $expense) => in_array($livewire->selectedPayer(), [null, $expense->company_id ?? Commitment::PERSONAL], true))
            ->values()->get($index);

        return Action::make($index === 0 ? 'payment' : 'secondPayment')->icon(Heroicon::OutlinedEye)->color('gray')
            ->label(fn (Commitment $record, ListCommitments $livewire) => $record->paymentsIn($livewire->selectedMonth())->count() > 1
                ? 'View '.($payment($record, $livewire)?->company_id === $record->split_company_id ? $record->splitCompany?->name : $record->company?->name)
                : 'View payment')
            ->visible(fn (Commitment $record, ListCommitments $livewire) => $payment($record, $livewire) !== null)
            ->url(fn (Commitment $record, ListCommitments $livewire) => ExpenseResource::getUrl('view', ['record' => $payment($record, $livewire)]));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCommitments::route('/'),
            'create' => CreateCommitment::route('/create'),
            'edit' => EditCommitment::route('/{record}/edit'),
        ];
    }
}
