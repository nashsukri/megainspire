<?php

namespace App\Filament\Resources\Companies;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Companies\Pages\CreateCompany;
use App\Filament\Resources\Companies\Pages\EditCompany;
use App\Filament\Resources\Companies\Pages\ListCompanies;
use App\Models\User;
use App\Modules\Expenses\Actions\SyncCompanyMembers;
use App\Modules\Expenses\Enums\CompanyRole;
use App\Modules\Expenses\Models\Company;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Companies in the expense tracker and the people who may use them. */
class CompanyResource extends BaseResource
{
    protected static ?string $model = Company::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = 'Expenses';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Company')->columns(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')->required()->maxLength(160)->unique(ignoreRecord: true),
                TextInput::make('registration_no')->label('SSM registration no.')->maxLength(40),
                Toggle::make('is_active')->label('Active')->default(true)
                    ->helperText('Switch off to archive: nobody can add expenses, and the old ones stay.'),
            ]),
            Section::make('People')->columns(['default' => 1, 'md' => 2])->schema([
                self::people('manager_ids', CompanyRole::Manager)->label('Managers')->required()
                    ->default(fn () => [auth()->id()])
                    ->helperText('See every expense of this company and mark them as paid back.'),
                self::people('member_ids', CompanyRole::Member)->label('Members')
                    ->helperText('Add expenses for this company and see only their own.'),
            ]),
        ]);
    }

    private static function people(string $name, CompanyRole $role): Select
    {
        return Select::make($name)->multiple()->searchable()->preload()
            ->options(fn (?Company $record) => SyncCompanyMembers::eligibleUsers()->pluck('name', 'id')
                // People whose account was deactivated stay listed until they are removed.
                ->union($record?->members->pluck('name', 'id') ?? []))
            ->formatStateUsing(fn (?Company $record, ?array $state) => $record
                ? $record->members->filter(fn (User $user) => $user->pivot->role === $role->value)->modelKeys()
                : $state);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->wrap()->description(fn (Company $record) => $record->registration_no),
                TextColumn::make('members_count')->counts('members')->label('People'),
                IconColumn::make('is_active')->label('Active')->boolean(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCompanies::route('/'),
            'create' => CreateCompany::route('/create'),
            'edit' => EditCompany::route('/{record}/edit'),
        ];
    }
}
