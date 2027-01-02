<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Filament\Resources\AuditLogs\Pages\ViewAuditLog;
use App\Filament\Resources\BaseResource;
use App\Modules\Core\Models\AuditLog;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Str;
use UnitEnum;

/** Read-only audit trail. Sensitive attributes are excluded when logs are written. */
class AuditLogResource extends BaseResource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFingerPrint;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Audit Logs';

    protected static ?int $navigationSort = 80;

    public static function subjectLabel(?string $type): string
    {
        return $type ? Str::headline($type) : '—';
    }

    /** @param array<string, mixed>|null $values @return array<string, string> */
    public static function flatten(?array $values): array
    {
        return collect($values ?? [])->map(fn ($v) => is_scalar($v) || $v === null ? (string) ($v ?? '∅') : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES))->all();
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Event')->columns(3)->columnSpanFull()->schema([
                TextEntry::make('created_at')->label('When')->dateTime('j M Y, g:i:s a'),
                TextEntry::make('event'),
                TextEntry::make('user.name')->label('By')->placeholder('System / website'),
                TextEntry::make('auditable_type')->label('Record')->formatStateUsing(fn (?string $state, AuditLog $record) => self::subjectLabel($state).' #'.$record->auditable_id),
                TextEntry::make('ip_address')->label('IP address')->placeholder('—'),
                TextEntry::make('url')->label('URL')->placeholder('—')->limit(80),
            ]),
            Section::make('Changes')->columns(2)->columnSpanFull()->schema([
                KeyValueEntry::make('old_values')->label('Before')->state(fn (AuditLog $r) => self::flatten($r->old_values)),
                KeyValueEntry::make('new_values')->label('After')->state(fn (AuditLog $r) => self::flatten($r->new_values)),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('user'))
            ->columns([
                TextColumn::make('created_at')->label('When')->dateTime('j M Y, g:i a')->sortable(),
                TextColumn::make('event')->badge()->color('gray')->searchable(),
                TextColumn::make('auditable_type')->label('Record')
                    ->formatStateUsing(fn (?string $state, AuditLog $record) => self::subjectLabel($state).' #'.$record->auditable_id),
                TextColumn::make('user.name')->label('By')->placeholder('System / website'),
                TextColumn::make('ip_address')->label('IP')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('event')->options(fn () => self::getEloquentQuery()->distinct()->orderBy('event')->pluck('event', 'event')->all()),
                SelectFilter::make('auditable_type')->label('Record type')
                    ->options(fn () => collect(Relation::morphMap())->keys()->mapWithKeys(fn ($k) => [$k => self::subjectLabel($k)])->sort()->all()),
                SelectFilter::make('user_id')->label('By')->relationship('user', 'name')->searchable(),
                Filter::make('created_at')->schema([
                    DatePicker::make('from'), DatePicker::make('until'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '>=', $d))
                    ->when($data['until'] ?? null, fn (Builder $q, $d) => $q->whereDate('created_at', '<=', $d))),
            ])
            ->recordActions([ViewAction::make()]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->visibleTo(auth()->user());
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
            'view' => ViewAuditLog::route('/{record}'),
        ];
    }
}
