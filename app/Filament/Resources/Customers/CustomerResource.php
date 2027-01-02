<?php

namespace App\Filament\Resources\Customers;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Filament\Resources\Customers\RelationManagers\InquiriesRelationManager;
use App\Filament\Resources\Organisations\OrganisationResource;
use App\Filament\Support\ContactButtons;
use App\Modules\Crm\Models\Customer;
use App\Modules\Crm\Models\Organisation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class CustomerResource extends BaseResource
{
    protected static ?string $model = Customer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'Customer Database';

    protected static ?int $navigationSort = 30;

    protected static ?string $recordTitleAttribute = 'full_name';

    public static function getGloballySearchableAttributes(): array
    {
        return ['full_name', 'email', 'phone'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')->columns(2)->columnSpanFull()->schema([
                TextInput::make('full_name')->required()->maxLength(160),
                TextInput::make('position')->maxLength(120),
                TextInput::make('email')->email()->required()->maxLength(190)
                    ->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state) => $state ? mb_strtolower(trim($state)) : null),
                TextInput::make('phone')->tel()->maxLength(30),
                Select::make('organisation_id')->label('Organisation')->relationship('organisation', 'name')
                    ->searchable()->preload()
                    ->createOptionForm(OrganisationResource::fields())
                    ->createOptionAction(fn ($action) => $action->visible(fn () => auth()->user()->can('create', Organisation::class))),
                Select::make('source')->options(['website' => 'Website', 'referral' => 'Referral', 'event' => 'Event', 'walk_in' => 'Walk-in', 'phone' => 'Phone', 'other' => 'Other'])->native(false),
                Textarea::make('notes')->label('Internal notes')->rows(4)->maxLength(5000)->columnSpanFull(),
            ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Contact')->columns(3)->columnSpanFull()->schema([
                ContactButtons::make(),
                TextEntry::make('full_name'),
                TextEntry::make('position')->placeholder('—'),
                TextEntry::make('organisation.name')->placeholder('—')
                    ->url(fn (Customer $r) => $r->organisation_id ? OrganisationResource::getUrl('edit', ['record' => $r->organisation_id]) : null),
                TextEntry::make('email')->copyable(),
                TextEntry::make('phone')->copyable()->placeholder('—'),
                TextEntry::make('source')->placeholder('—'),
                TextEntry::make('notes')->label('Internal notes')->columnSpanFull()->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Name')->searchable()->sortable()->description(fn (Customer $r) => $r->position),
                TextColumn::make('organisation.name')->searchable()->placeholder('—'),
                TextColumn::make('email')->searchable()->copyable(),
                TextColumn::make('phone')->searchable()->placeholder('—'),
                TextColumn::make('inquiries_count')->counts('inquiries')->label('Inquiries')->sortable(),
                TextColumn::make('created_at')->label('Since')->date('j M Y')->sortable(),
            ])
            ->filters([TrashedFilter::make()->visible(fn () => auth()->user()->can('customers.manage'))])
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [InquiriesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCustomers::route('/'),
            'create' => CreateCustomer::route('/create'),
            'view' => ViewCustomer::route('/{record}'),
            'edit' => EditCustomer::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
