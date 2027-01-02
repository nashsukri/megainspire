<?php

namespace App\Filament\Resources\Users;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\User;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Identity\Support\RoleName;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * Staff accounts ("Users & Roles"). Only staff roles can be assigned in Phase 1; the Super Admin
 * role can only be granted or edited by a Super Admin, and users cannot lock themselves out.
 */
class UserResource extends BaseResource
{
    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Users & Roles';

    protected static ?string $modelLabel = 'staff user';

    protected static ?int $navigationSort = 70;

    protected static ?string $recordTitleAttribute = 'name';

    /** @return array<string, string> role name => label the current user may assign */
    public static function assignableRoles(): array
    {
        $roles = RoleName::staff();
        if (! auth()->user()?->isSuperAdmin()) {
            $roles = array_values(array_diff($roles, [RoleName::SuperAdmin->value]));
        }

        return collect($roles)->mapWithKeys(fn (string $r) => [$r => RoleName::from($r)->label()])->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Account')->columns(2)->columnSpanFull()->schema([
                TextInput::make('name')->required()->maxLength(120),
                TextInput::make('email')->email()->required()->maxLength(190)->unique(ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state) => $state ? mb_strtolower(trim($state)) : null),
                TextInput::make('phone')->tel()->maxLength(30),
                Select::make('locale')->label('Email language')->options(['en' => 'English', 'ms' => 'Bahasa Melayu'])->default('en')->native(false),
                Select::make('role')->label('Role')->required()->native(false)
                    ->options(fn () => self::assignableRoles())
                    ->in(fn () => array_keys(self::assignableRoles()))
                    ->formatStateUsing(fn (?User $record) => $record?->roles->first()?->name)
                    ->dehydrated(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user()))
                    ->helperText(fn (?User $record) => $record?->is(auth()->user()) ? 'You cannot change your own role.' : 'Permissions per role are listed under Roles.'),
                Toggle::make('is_active')->label('Active (can sign in)')->default(true)->inline(false)
                    ->disabled(fn (?User $record) => $record?->is(auth()->user())),
            ]),
            Section::make('Password')->columns(2)->columnSpanFull()
                ->description(fn (string $operation) => $operation === 'edit' ? 'Leave empty to keep the current password.' : null)
                ->schema([
                    TextInput::make('password')->password()->revealable()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->rule(Password::min(12)->letters()->mixedCase()->numbers())
                        ->confirmed()
                        ->dehydrated(fn (?string $state) => filled($state)),
                    TextInput::make('password_confirmation')->password()->revealable()->dehydrated(false)
                        ->required(fn (string $operation) => $operation === 'create'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')->searchable()->sortable()->description(fn (User $r) => $r->email),
                TextColumn::make('roles.name')->label('Role')->badge()
                    ->formatStateUsing(fn (string $state) => RoleName::tryFrom($state)?->label() ?? $state),
                IconColumn::make('is_active')->label('Active')->boolean(),
                IconColumn::make('two_step')->label('Two-step login')->boolean()->state(fn (User $record) => $record->hasTwoStepLogin()),
                TextColumn::make('last_login_at')->label('Last sign-in')->since()->placeholder('Never')->sortable(),
            ])
            ->filters([
                SelectFilter::make('roles')->relationship('roles', 'name')
                    ->getOptionLabelFromRecordUsing(fn ($record) => RoleName::tryFrom($record->name)?->label() ?? $record->name),
                TernaryFilter::make('is_active')->label('Active'),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make(), RestoreAction::make()]);
    }

    /** Staff only: Customer/Partner accounts belong to future portals. */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where(fn (Builder $query) => $query
            ->whereHas('roles', fn (Builder $q) => $q->whereIn('name', RoleName::staff()))
            ->orWhereDoesntHave('roles'));
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }

    /** Applies the role chosen in the form, re-checking that the current user may grant it. */
    public static function syncRole(User $user, ?string $role): void
    {
        if ($role === null || $user->is(auth()->user())) {
            return;
        }
        abort_unless(array_key_exists($role, self::assignableRoles()), 403);

        $old = $user->roles->pluck('name')->all();
        $user->syncRoles([$role]);
        if ($old !== [$role]) {
            AuditLog::record('roles_changed', $user, ['roles' => $old], ['roles' => [$role]]);
        }
    }

    /** Guards fields the form disables for the current user. */
    public static function protectSelf(?User $record): Closure
    {
        return fn (array $data) => $record?->is(auth()->user()) ? array_diff_key($data, ['is_active' => true]) : $data;
    }
}
