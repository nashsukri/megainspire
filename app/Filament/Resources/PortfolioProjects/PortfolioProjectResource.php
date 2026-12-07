<?php

namespace App\Filament\Resources\PortfolioProjects;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\PortfolioProjects\Pages\CreatePortfolioProject;
use App\Filament\Resources\PortfolioProjects\Pages\EditPortfolioProject;
use App\Filament\Resources\PortfolioProjects\Pages\ListPortfolioProjects;
use App\Filament\Support\Fields;
use App\Filament\Support\Translatable;
use App\Modules\Core\Enums\PublishStatus;
use App\Modules\Portfolio\Models\PortfolioProject;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/** Real, completed projects only. Client names are shown only with the client's permission. */
class PortfolioProjectResource extends BaseResource
{
    protected static ?string $model = PortfolioProject::class;

    protected static ?string $recordRouteKeyName = 'id';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?string $navigationLabel = 'Portfolio';

    protected static ?string $modelLabel = 'portfolio project';

    protected static ?int $navigationSort = 60;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Project')->columns(2)->schema([
                    Fields::title()->columnSpanFull(),
                    Fields::slug('/portfolio/')->columnSpanFull(),
                    TextInput::make('client_display_name')->label('Client name (as permitted)')->maxLength(200)
                        ->helperText('Leave empty, or use a description such as "Government agency", unless the client agreed to be named.'),
                    TextInput::make('category')->maxLength(120)->placeholder('e.g. Corporate dinner'),
                    DatePicker::make('event_date')->native(false),
                    TextInput::make('location')->maxLength(200),
                    TagsInput::make('services_provided')->columnSpanFull(),
                    Textarea::make('summary')->rows(2)->maxLength(400)->columnSpanFull(),
                    Fields::richText('description'),
                ]),
                Section::make('Gallery')->collapsible()->schema([
                    Repeater::make('images')->relationship()->orderColumn('sort_order')->reorderable()
                        ->defaultItems(0)->maxItems(24)->grid(2)->addActionLabel('Add photo')
                        ->schema([
                            Fields::image('path', 'portfolio/gallery')->label('Photo')->required()->imageEditor(false),
                            TextInput::make('alt_text')->label('Alt text')->required()->maxLength(200),
                            TextInput::make('caption')->maxLength(200),
                        ]),
                ]),
                Translatable::section([
                    'title' => TextInput::make('ms_title')->label('Title')->maxLength(200),
                    'summary' => Textarea::make('ms_summary')->label('Summary')->rows(2)->maxLength(400),
                    'description' => Fields::richText('ms_description')->label('Description'),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Fields::publishing(),
                Section::make('Display')->schema([
                    Select::make('business_division_id')->label('Division')->relationship('division', 'name')->native(false),
                    Fields::image('cover_image_path', 'portfolio')->label('Cover image'),
                    Toggle::make('is_featured')->label('Feature on homepage'),
                ]),
                Fields::seo(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('event_date', 'desc')
            ->columns([
                ImageColumn::make('cover_image_path')->label('')->disk('public')->imageHeight(40),
                TextColumn::make('title')->searchable()->sortable()->wrap(),
                TextColumn::make('division.short_name')->label('Division')->placeholder('—'),
                TextColumn::make('event_date')->date('M Y')->sortable()->placeholder('—'),
                IconColumn::make('is_featured')->label('Featured')->boolean(),
                TextColumn::make('status')->badge(),
            ])
            ->filters([
                SelectFilter::make('business_division_id')->label('Division')->relationship('division', 'name'),
                SelectFilter::make('status')->options(PublishStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (PortfolioProject $r) => url('/portfolio/'.$r->slug))->openUrlInNewTab()
                    ->visible(fn (PortfolioProject $r) => $r->isPublished()),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPortfolioProjects::route('/'),
            'create' => CreatePortfolioProject::route('/create'),
            'edit' => EditPortfolioProject::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
