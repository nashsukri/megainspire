<?php

namespace App\Filament\Resources\CmsPages;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\CmsPages\Pages\CreateCmsPage;
use App\Filament\Resources\CmsPages\Pages\EditCmsPage;
use App\Filament\Resources\CmsPages\Pages\ListCmsPages;
use App\Filament\Support\Fields;
use App\Filament\Support\Translatable;
use App\Modules\Cms\Models\CmsPage;
use App\Modules\Core\Enums\PublishStatus;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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

class CmsPageResource extends BaseResource
{
    protected static ?string $model = CmsPage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?string $navigationLabel = 'Pages';

    protected static ?string $modelLabel = 'page';

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Content')->schema([
                    Fields::title(),
                    Fields::slug('/pages/')
                        ->disabled(fn (?CmsPage $record) => $record?->isRouted())
                        ->helperText(fn (?CmsPage $record) => $record?->isRouted()
                            ? 'This page has a fixed website address and its slug cannot change.'
                            : 'New pages are published at /pages/{slug}.'),
                    Textarea::make('excerpt')->label('Introduction')->rows(2)->maxLength(400),
                    Fields::richText('body'),
                ]),
                Translatable::section([
                    'title' => TextInput::make('ms_title')->label('Title')->maxLength(200),
                    'excerpt' => Textarea::make('ms_excerpt')->label('Introduction')->rows(2)->maxLength(400),
                    'body' => Fields::richText('ms_body')->label('Body'),
                    'seo_title' => TextInput::make('ms_seo_title')->label('SEO title')->maxLength(70),
                    'seo_description' => Textarea::make('ms_seo_description')->label('Meta description')->rows(2)->maxLength(160),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Fields::publishing(),
                Section::make('Layout')->schema([
                    Select::make('template')->options([
                        'default' => 'Standard page', 'about' => 'About', 'consultancy' => 'Consultancy', 'legal' => 'Legal (shows last-updated date)',
                    ])->default('default')->required()->native(false),
                    Fields::image('og_image_path', 'pages')->label('Sharing image'),
                ]),
                Fields::seo(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->description(fn (CmsPage $record) => parse_url($record->publicUrl(), PHP_URL_PATH)),
                TextColumn::make('template')->badge()->color('gray'),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('updated_at')->label('Updated')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(PublishStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                Action::make('open')->icon(Heroicon::OutlinedArrowTopRightOnSquare)->color('gray')
                    ->url(fn (CmsPage $record) => $record->publicUrl())->openUrlInNewTab()
                    ->visible(fn (CmsPage $record) => $record->isPublished()),
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCmsPages::route('/'),
            'create' => CreateCmsPage::route('/create'),
            'edit' => EditCmsPage::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
