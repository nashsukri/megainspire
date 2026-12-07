<?php

namespace App\Filament\Resources\Events;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Events\RelationManagers\BclLinksRelationManager;
use App\Filament\Support\BclUrl;
use App\Filament\Support\Fields;
use App\Filament\Support\Translatable;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Events\Enums\RegistrationStatus;
use App\Modules\Events\Models\Event;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * Event listings. Registration, tickets and payment happen on BCL.my: InspireONE only stores
 * display information and validated outbound BCL links (Phase 1, no API integration).
 */
class EventResource extends BaseResource
{
    protected static ?string $model = Event::class;

    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Event Management';

    protected static ?string $navigationLabel = 'All Events';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getGloballySearchableAttributes(): array
    {
        return ['title', 'event_code', 'venue'];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Event')->columns(2)->schema([
                    Fields::title()->label('Event name')->columnSpanFull(),
                    Fields::slug('/events/')->columnSpanFull(),
                    Textarea::make('summary')->rows(2)->maxLength(400)->columnSpanFull(),
                    Fields::richText('description'),
                ]),
                Section::make('Date and venue')->columns(2)->schema([
                    DateTimePicker::make('starts_at')->label('Starts')->required()->seconds(false),
                    DateTimePicker::make('ends_at')->label('Ends')->seconds(false)->after('starts_at'),
                    TextInput::make('venue')->maxLength(200)->columnSpanFull(),
                    TextInput::make('city')->maxLength(100),
                    Select::make('state')->options(MalaysianState::class)->native(false),
                    TextInput::make('organiser')->maxLength(200)->placeholder('Mega Inspire Enterprise'),
                ]),
                Translatable::section([
                    'title' => TextInput::make('ms_title')->label('Event name')->maxLength(200),
                    'summary' => Textarea::make('ms_summary')->label('Summary')->rows(2)->maxLength(400),
                    'description' => Fields::richText('ms_description')->label('Description'),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Fields::publishing(),
                Section::make('Registration (BCL.my)')->schema([
                    TextInput::make('event_code')->label('Internal event ID')->disabled()->dehydrated(false)
                        ->placeholder('Assigned on save'),
                    Select::make('registration_status')->options(RegistrationStatus::class)
                        ->default(RegistrationStatus::ComingSoon)->required()->native(false)
                        ->helperText('Registration buttons only show while registration is open.'),
                    BclUrl::field('bcl_event_url')->label('BCL event page URL')
                        ->helperText('Used for Register / Buy ticket unless a specific link is added below.'),
                    TextInput::make('ticket_price_display')->label('Ticket price (display only)')->maxLength(120)
                        ->placeholder('e.g. From RM150'),
                    Toggle::make('is_free')->label('Free event'),
                ]),
                Section::make('Display')->schema([
                    Select::make('business_division_id')->label('Division')->relationship('division', 'name')->native(false),
                    Fields::image('banner_path', 'events')->label('Banner'),
                    Toggle::make('is_featured')->label('Feature on homepage'),
                ]),
                Fields::seo(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->wrap()->description(fn (Event $r) => $r->event_code),
                TextColumn::make('starts_at')->label('Date')->dateTime('j M Y, g:i a')->sortable(),
                TextColumn::make('venue')->placeholder('—')->description(fn (Event $r) => $r->city)->toggleable(),
                TextColumn::make('registration_status')->label('Registration')->badge(),
                TextColumn::make('status')->badge(),
                TextColumn::make('bcl_links_count')->counts('bclLinks')->label('BCL links')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PublishStatus::class),
                SelectFilter::make('registration_status')->options(RegistrationStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (Event $r) => url('/events/'.$r->slug))->openUrlInNewTab()
                    ->visible(fn (Event $r) => $r->isPublished()),
                EditAction::make(),
            ]);
    }

    public static function getRelations(): array
    {
        return [BclLinksRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListEvents::route('/'),
            'create' => CreateEvent::route('/create'),
            'edit' => EditEvent::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
