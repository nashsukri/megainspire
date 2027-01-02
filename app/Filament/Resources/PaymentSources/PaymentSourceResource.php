<?php

namespace App\Filament\Resources\PaymentSources;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\PaymentSources\Pages\CreatePaymentSource;
use App\Filament\Resources\PaymentSources\Pages\EditPaymentSource;
use App\Filament\Resources\PaymentSources\Pages\ListPaymentSources;
use App\Modules\Expenses\Enums\PaymentMethod;
use App\Modules\Expenses\Models\PaymentSource;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Layout\Split;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** The user's own cards, accounts and wallets, as offered under "Paid with". */
class PaymentSourceResource extends BaseResource
{
    protected static ?string $model = PaymentSource::class;

    protected static ?string $slug = 'cards-and-wallets';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Expenses';

    protected static ?string $modelLabel = 'card or wallet';

    protected static ?string $pluralModelLabel = 'cards & wallets';

    protected static ?int $navigationSort = 18;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', auth()->id());
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make()->schema([
                ...self::fields(),
                Toggle::make('is_active')->label('Show under "Paid with"')->default(true)
                    ->helperText('Switch off a card you no longer use. Old expenses keep its name.'),
            ]),
        ]);
    }

    /** @return list<ToggleButtons|TextInput> also used to add one while entering an expense */
    public static function fields(): array
    {
        return [
            ToggleButtons::make('method')->label('What is it?')->required()
                ->options(collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $method) => [$method->value => $method->shortLabel()])->all())
                ->icons(collect(PaymentMethod::cases())->mapWithKeys(fn (PaymentMethod $method) => [$method->value => $method->getIcon()])->all())->default(PaymentMethod::DebitCard->value)
                ->extraAttributes(['class' => 'mi-tiles']),
            TextInput::make('name')->required()->maxLength(40)->placeholder('CIMB')
                ->datalist(['CIMB', 'Maybank', 'Public Bank', 'RHB', 'Hong Leong', 'AmBank', 'Bank Islam', 'BSN', 'TnG', 'GrabPay', 'ShopeePay', 'Boost', 'MAE', 'SPayLater'])
                ->helperText('The bank or wallet, for example CIMB or TnG. Never the card number.'),
        ];
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(fn (Builder $query) => $query->orderByDesc('is_active')->orderBy('method')->orderBy('name'))
            ->paginated(false)
            ->emptyStateIcon(Heroicon::OutlinedCreditCard)
            ->emptyStateHeading('No cards or wallets yet')
            ->emptyStateDescription('Add yours, such as Debit Card - CIMB or E-Wallet - TnG, to choose it under "Paid with".')
            ->columns([
                Split::make([
                    IconColumn::make('method')->grow(false)->color('primary')->extraAttributes(['class' => 'mi-tile-icon']),
                    TextColumn::make('name')->weight(FontWeight::SemiBold)
                        ->formatStateUsing(fn (PaymentSource $record) => $record->label()),
                    TextColumn::make('is_active')->badge()->color('gray')->grow(false)
                        ->state(fn (PaymentSource $record) => $record->is_active ? null : 'Switched off'),
                ]),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPaymentSources::route('/'),
            'create' => CreatePaymentSource::route('/create'),
            'edit' => EditPaymentSource::route('/{record}/edit'),
        ];
    }
}
