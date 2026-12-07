<?php

namespace App\Filament\Resources\BclLinks;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\BclLinks\Pages\ManageBclLinks;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Support\BclUrl;
use App\Modules\Events\Enums\BclLinkType;
use App\Modules\Events\Models\BclEventMapping;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Validation\Rules\Unique;
use UnitEnum;

/**
 * "BCL Registration Links": every event's external BCL.my links in one place.
 * Links are stored and validated only; no BCL API calls are made in Phase 1.
 */
class BclLinkResource extends BaseResource
{
    protected static ?string $model = BclEventMapping::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLink;

    protected static string|UnitEnum|null $navigationGroup = 'Event Management';

    protected static ?string $navigationLabel = 'BCL Registration Links';

    protected static ?string $modelLabel = 'BCL link';

    protected static ?string $slug = 'bcl-links';

    protected static ?int $navigationSort = 40;

    public static function form(Schema $schema, bool $withEvent = true): Schema
    {
        $eventId = fn (Get $get, $livewire) => $livewire instanceof RelationManager ? $livewire->getOwnerRecord()->getKey() : $get('event_id');

        return $schema->columns(2)->components(array_values(array_filter([
            $withEvent ? Select::make('event_id')->relationship('event', 'title')->searchable()->preload()->required()->live()->columnSpanFull() : null,
            Select::make('link_type')->label('Link type')->options(BclLinkType::class)->required()->native(false)
                ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get, $livewire) => $rule->where('event_id', $eventId($get, $livewire)))
                ->validationMessages(['unique' => 'This event already has a link of this type.']),
            TextInput::make('label')->label('Button label (optional)')->maxLength(120),
            BclUrl::field('url')->label('BCL URL')->required()->columnSpanFull(),
            TextInput::make('bcl_reference')->label('BCL reference (optional)')->maxLength(120)
                ->helperText('For your records, e.g. the event code shown on BCL.my.'),
            Toggle::make('is_active')->label('Active')->default(true)->inline(false),
        ])));
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('event.title')->label('Event')->searchable()->wrap()
                    ->url(fn (BclEventMapping $r) => EventResource::getUrl('edit', ['record' => $r->event_id]))
                    ->hidden(fn ($livewire) => $livewire instanceof RelationManager),
                TextColumn::make('link_type')->label('Type')->badge()->color('gray'),
                TextColumn::make('url')->label('URL')->limit(50)->copyable()->url(fn (BclEventMapping $r) => $r->url)->openUrlInNewTab(),
                ToggleColumn::make('is_active')->label('Active')
                    ->disabled(fn () => ! auth()->user()->can('events.manage')),
                TextColumn::make('updated_at')->label('Updated')->since(),
            ])
            ->filters([SelectFilter::make('link_type')->label('Type')->options(BclLinkType::class)]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageBclLinks::route('/')];
    }

    /** @return list<Action> */
    public static function rowActions(): array
    {
        return [EditAction::make(), DeleteAction::make()];
    }

    public static function createAction(): CreateAction
    {
        return CreateAction::make()->label('Add BCL link');
    }
}
