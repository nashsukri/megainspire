<?php

namespace App\Filament\Support;

use App\Modules\Core\Enums\PublishStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Str;

/** Shared InspireONE form fields so every resource behaves the same way. */
final class Fields
{
    /** Title that fills an empty slug while creating. */
    public static function title(string $name = 'title', string $slugField = 'slug'): TextInput
    {
        return TextInput::make($name)
            ->required()
            ->maxLength(200)
            ->live(onBlur: true)
            ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) use ($slugField): void {
                if ($operation === 'create' && blank($get($slugField))) {
                    $set($slugField, Str::slug((string) $state));
                }
            });
    }

    public static function slug(string $prefix = '/', string $name = 'slug'): TextInput
    {
        return TextInput::make($name)
            ->label('URL slug')
            ->required()
            ->maxLength(160)
            ->alphaDash()
            ->unique(ignoreRecord: true)
            ->prefix($prefix)
            ->helperText('Lowercase letters, numbers and hyphens. Changing it breaks existing links.');
    }

    public static function publishing(): Section
    {
        return Section::make('Publishing')->schema([
            Select::make('status')->options(PublishStatus::class)->default(PublishStatus::Draft)->required()->native(false),
            DateTimePicker::make('published_at')->label('Publish from')->seconds(false)
                ->helperText('Optional. Leave empty to publish immediately when status is Published.'),
        ]);
    }

    public static function seo(): Section
    {
        return Section::make('Search engines')->collapsible()->collapsed()->schema([
            TextInput::make('seo_title')->label('SEO title')->maxLength(70)->helperText('Defaults to the title.'),
            Textarea::make('seo_description')->label('Meta description')->rows(2)->maxLength(160)->helperText('Defaults to the summary.'),
        ]);
    }

    /** Public image (website photography). Never use for confidential documents. */
    public static function image(string $name, string $directory, int $maxKb = 4096): FileUpload
    {
        return FileUpload::make($name)
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->disk('public')
            ->directory($directory)
            ->visibility('public')
            ->maxSize($maxKb)
            ->imageEditor();
    }

    /** Rich text; HTML is sanitised again by the model on save (SanitizesRichText). */
    public static function richText(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([
                ['bold', 'italic', 'underline', 'link'],
                ['h2', 'h3', 'blockquote'],
                ['bulletList', 'orderedList', 'table'],
                ['attachFiles'],
                ['undo', 'redo'],
            ])
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsDirectory('content')
            ->fileAttachmentsVisibility('public')
            ->columnSpanFull();
    }
}
