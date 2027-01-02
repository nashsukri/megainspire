<?php

namespace App\Filament\Resources\Commitments;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Commitments\Pages\CreateCommitment;
use App\Filament\Resources\Commitments\Pages\EditCommitment;
use App\Filament\Resources\Commitments\Pages\ListCommitments;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Expenses\Schemas\ExpenseForm;
use App\Modules\Expenses\Actions\PayCommitment;
use App\Modules\Expenses\Enums\CommitmentStatus;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Enums\ExpenseCategory;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\Commitment;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\Ledgers;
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
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\Layout\Stack;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Bills that return every month, per company and personal, with what is paid, due and overdue. */
class CommitmentResource extends BaseResource
{
    protected static ?string $model = Commitment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Expenses';

    protected static ?string $modelLabel = 'monthly commitment';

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
        return parent::getEloquentQuery()->visibleTo(auth()->user())->with('company.members');
    }

    public static function form(Schema $schema): Schema
    {
        $isCompany = ExpenseForm::isCompany(...);

        return $schema->columns(1)->components([
            Section::make()->columns(['default' => 1, 'md' => 2])->schema([
                ToggleButtons::make('ledger')->label('Whose commitment is it?')->inline()->required()->live()->columnSpanFull()
                    ->options(fn (?Commitment $record) => Ledgers::options(auth()->user(), CompanyRole::Manager, $record?->company_id))
                    ->afterStateUpdated(function (Get $get, Set $set) use ($isCompany): void {
                        if (! array_key_exists((string) $get('category'), ExpenseCategory::options($isCompany($get)))) {
                            $set('category', null);
                        }
                    }),
                TextInput::make('name')->required()->maxLength(120)->placeholder('Electricity')
                    ->datalist(['Electricity', 'Water', 'Premises rental', 'Telephone', 'Internet', 'Insurance', 'Salaries', 'Vehicle loan', 'Software subscription']),
                Select::make('category')->required()->options(fn (Get $get) => ExpenseCategory::options($isCompany($get))),
                ExpenseForm::amount()->label('Usual amount per month')
                    ->helperText('If the bill changes every month, enter a typical amount. You enter the real one when you pay.'),
                Select::make('due_day')->label('Due every month on day')->required()->default(1)
                    ->options(array_combine(range(1, 31), range(1, 31)))
                    ->helperText('Day 31 means the last day in shorter months.'),
                TextInput::make('merchant')->label('Paid to')->maxLength(160)->placeholder('Landlord, utility or telephone company'),
                Select::make('payment_method')->label('Usually paid with')->required()
                    ->options(PaymentMethod::class)->default(PaymentMethod::BankTransfer),
                DatePicker::make('starts_on')->label('Starts')->required()->default(fn () => today()->startOfMonth()),
                DatePicker::make('ends_on')->label('Ends')->afterOrEqual('starts_on')
                    ->helperText('Leave empty if there is no end date. Set it when a contract or loan finishes.'),
                Textarea::make('notes')->rows(2)->maxLength(2000)->columnSpanFull()->placeholder('Account or contract number'),
            ]),
        ]);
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
            ->emptyStateHeading('No monthly commitments')
            ->emptyStateDescription('Add rent, electricity, telephone and other bills that return every month.')
            ->columns([
                Split::make([
                    Stack::make([
                        TextColumn::make('name')->weight(FontWeight::SemiBold)->searchable(['name', 'merchant']),
                        TextColumn::make('summary')->color('gray')->wrap()
                            ->state(fn (Commitment $record, ListCommitments $livewire) => collect([
                                'Due '.$record->dueIn($livewire->selectedMonth())->format('j M'),
                                $record->ledgerName(),
                                $record->merchant,
                            ])->filter()->implode(' · ')),
                        TextColumn::make('status')->badge()
                            ->state(fn (Commitment $record, ListCommitments $livewire) => self::statusLabel($record, $livewire->selectedMonth()))
                            ->color(fn (Commitment $record, ListCommitments $livewire) => match ($record->statusIn($livewire->selectedMonth())) {
                                CommitmentStatus::Paid => 'success',
                                CommitmentStatus::Overdue => 'danger',
                                CommitmentStatus::Due => 'warning',
                            }),
                    ])->space(1),
                    TextColumn::make('amount')->alignment(Alignment::End)->weight(FontWeight::Bold)->grow(false)
                        ->state(fn (Commitment $record, ListCommitments $livewire) => Expense::money($record->amountIn($livewire->selectedMonth()))),
                ]),
            ])
            ->recordActions([self::payAction(), self::paymentAction()]);
    }

    private static function statusLabel(Commitment $record, CarbonImmutable $month): string
    {
        return match ($record->statusIn($month)) {
            CommitmentStatus::Paid => 'Paid '.$record->paymentFor($month)->spent_on->format('j M'),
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
            ->visible(fn (Commitment $record, ListCommitments $livewire) => $record->paymentFor($livewire->selectedMonth()) === null
                && auth()->user()->can('pay', $record))
            ->modalHeading(fn (Commitment $record, ListCommitments $livewire) => $record->name.', '.$livewire->selectedMonth()->format('F Y'))
            ->modalDescription('Saves the payment in your expenses.')
            ->modalSubmitActionLabel('Save payment')
            ->fillForm(fn (Commitment $record) => [
                'amount' => $record->amount, 'spent_on' => today()->toDateString(), 'payment_method' => $record->payment_method->value,
            ])
            ->schema([
                ExpenseForm::amount()->label('Amount paid'),
                DatePicker::make('spent_on')->label('Paid on')->required()->maxDate(fn () => today()->addDay()),
                Select::make('payment_method')->label('Paid with')->required()->options(PaymentMethod::class),
                Toggle::make('paid_personally')->label('I used my own money')->helperText('The company still has to pay this back.')
                    ->visible(fn (Commitment $record) => ! $record->isPersonal()),
                ExpenseForm::receipt(),
                Hidden::make('receipt_name'),
            ])
            ->action(fn (Commitment $record, array $data, ListCommitments $livewire) => app(PayCommitment::class)
                ->handle($record, $livewire->selectedMonth(), $data, auth()->user()))
            ->successNotificationTitle('Payment saved');
    }

    private static function paymentAction(): Action
    {
        return Action::make('payment')->label('View payment')->icon(Heroicon::OutlinedEye)->color('gray')
            ->visible(fn (Commitment $record, ListCommitments $livewire) => $record->paymentFor($livewire->selectedMonth()) !== null)
            ->url(fn (Commitment $record, ListCommitments $livewire) => ExpenseResource::getUrl('view', [
                'record' => $record->paymentFor($livewire->selectedMonth()),
            ]));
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
