<?php

namespace App\Filament\Resources\Roles;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Modules\Identity\Support\PermissionCatalogue;
use App\Modules\Identity\Support\RoleName;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;
use UnitEnum;

/**
 * Phase 1 roles are fixed; their permissions can be adjusted. Super Admin always has every
 * permission and cannot be edited. Customer and Partner roles are reserved for future portals.
 */
class RoleResource extends BaseResource
{
    protected static ?string $model = Role::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Roles';

    protected static ?int $navigationSort = 75;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->whereIn('name', RoleName::staff());
    }

    public static function label(Role $role): string
    {
        return RoleName::tryFrom($role->name)?->label() ?? $role->name;
    }

    public static function form(Schema $schema): Schema
    {
        $descriptions = PermissionCatalogue::permissions();

        return $schema->components([
            Section::make('Role')->columnSpanFull()->schema([
                TextEntry::make('name')->label('Role')->state(fn (Role $record) => self::label($record)),
            ]),
            Section::make('Permissions')->columnSpanFull()
                ->description('Changes apply immediately to every user with this role. Access is enforced on the server.')
                ->schema([
                    CheckboxList::make('permissions')->hiddenLabel()
                        ->relationship('permissions', 'name', fn (Builder $query) => $query->whereIn('name', array_keys($descriptions))->orderBy('name'))
                        ->getOptionLabelFromRecordUsing(fn ($record) => $record->name)
                        ->descriptions($descriptions)
                        ->columns(2)
                        ->bulkToggleable()
                        ->searchable(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->paginated(false)
            ->columns([
                TextColumn::make('name')->label('Role')->formatStateUsing(fn (Role $record) => self::label($record)),
                TextColumn::make('permissions_count')->counts('permissions')->label('Permissions'),
                TextColumn::make('users_count')->counts('users')->label('Users'),
            ])
            ->recordActions([
                EditAction::make()->visible(fn (Role $record) => $record->name !== RoleName::SuperAdmin->value),
            ]);
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function canEdit($record): bool
    {
        return $record->name !== RoleName::SuperAdmin->value && parent::canEdit($record);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoles::route('/'),
            'edit' => EditRole::route('/{record}/edit'),
        ];
    }
}
