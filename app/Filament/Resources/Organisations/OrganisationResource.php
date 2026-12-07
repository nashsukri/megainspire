<?php

namespace App\Filament\Resources\Organisations;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Organisations\Pages\CreateOrganisation;
use App\Filament\Resources\Organisations\Pages\EditOrganisation;
use App\Filament\Resources\Organisations\Pages\ListOrganisations;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Crm\Models\Organisation;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

class OrganisationResource extends BaseResource
{
    protected static ?string $model = Organisation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static string|UnitEnum|null $navigationGroup = 'Customer Management';

    protected static ?string $navigationLabel = 'Organisations';

    protected static ?int $navigationSort = 35;

    protected static ?string $recordTitleAttribute = 'name';

    /** @return list<Field> */
    public static function fields(): array
    {
        return [
            TextInput::make('name')->required()->maxLength(200),
            TextInput::make('registration_no')->label('SSM registration no.')->maxLength(40),
            TextInput::make('industry')->maxLength(120),
            TextInput::make('website')->url()->maxLength(255),
            TextInput::make('email')->email()->maxLength(190),
            TextInput::make('phone')->tel()->maxLength(30),
            Textarea::make('address')->rows(2)->maxLength(500),
            Select::make('state')->options(MalaysianState::class)->native(false),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([Section::make('Organisation')->columns(2)->columnSpanFull()->schema(self::fields())]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('industry')->placeholder('—'),
                TextColumn::make('state')->placeholder('—'),
                TextColumn::make('customers_count')->counts('customers')->label('Contacts'),
                TextColumn::make('inquiries_count')->counts('inquiries')->label('Inquiries'),
            ])
            ->filters([TrashedFilter::make()->visible(fn () => auth()->user()->can('customers.manage'))])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrganisations::route('/'),
            'create' => CreateOrganisation::route('/create'),
            'edit' => EditOrganisation::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
