<?php

namespace App\Filament\Resources\MediaPosts;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\MediaPosts\Pages\CreateMediaPost;
use App\Filament\Resources\MediaPosts\Pages\EditMediaPost;
use App\Filament\Resources\MediaPosts\Pages\ListMediaPosts;
use App\Filament\Support\Fields;
use App\Filament\Support\Translatable;
use App\Modules\Cms\Models\MediaPost;
use App\Modules\Core\Enums\PublishStatus;
use BackedEnum;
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

/** Media Centre posts. The public Media Centre page is planned; posts can be prepared now. */
class MediaPostResource extends BaseResource
{
    protected static ?string $model = MediaPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?string $navigationLabel = 'Media Centre';

    protected static ?string $modelLabel = 'media post';

    protected static ?int $navigationSort = 80;

    protected static ?string $recordTitleAttribute = 'title';

    public const TYPES = ['news' => 'News', 'article' => 'Article', 'announcement' => 'Announcement', 'video' => 'Video', 'gallery' => 'Gallery'];

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Group::make()->columnSpan(2)->schema([
                Section::make('Content')->schema([
                    Fields::title(),
                    Fields::slug('/media-centre/'),
                    Textarea::make('excerpt')->label('Summary')->rows(2)->maxLength(400),
                    Fields::richText('body'),
                    TextInput::make('video_url')->label('Video link')->url()->maxLength(500)
                        ->rule('regex:/^https:\/\//')->helperText('Optional https link (e.g. YouTube).'),
                ]),
                Translatable::section([
                    'title' => TextInput::make('ms_title')->label('Title')->maxLength(200),
                    'excerpt' => Textarea::make('ms_excerpt')->label('Summary')->rows(2)->maxLength(400),
                    'body' => Fields::richText('ms_body')->label('Body'),
                ]),
            ]),
            Group::make()->columnSpan(1)->schema([
                Fields::publishing(),
                Section::make('Details')->schema([
                    Select::make('type')->options(self::TYPES)->default('news')->required()->native(false),
                    Fields::image('cover_image_path', 'media')->label('Cover image'),
                ]),
                Fields::seo(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->wrap(),
                TextColumn::make('type')->badge()->color('gray')->formatStateUsing(fn (string $state) => self::TYPES[$state] ?? $state),
                TextColumn::make('status')->badge()->sortable(),
                TextColumn::make('published_at')->dateTime('j M Y')->sortable()->placeholder('—'),
                TextColumn::make('author.name')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('type')->options(self::TYPES),
                SelectFilter::make('status')->options(PublishStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMediaPosts::route('/'),
            'create' => CreateMediaPost::route('/create'),
            'edit' => EditMediaPost::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
