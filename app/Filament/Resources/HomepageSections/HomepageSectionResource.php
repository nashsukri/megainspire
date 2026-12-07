<?php

namespace App\Filament\Resources\HomepageSections;

use App\Filament\Resources\BaseResource;
use App\Filament\Resources\HomepageSections\Pages\EditHomepageSection;
use App\Filament\Resources\HomepageSections\Pages\ListHomepageSections;
use App\Filament\Support\Translatable;
use App\Modules\Cms\Models\HomepageSection;
use BackedEnum;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Homepage sections are fixed (their keys map to Vue components); staff edit copy, order and visibility.
 * Structured items (cards, steps, buttons) are edited as JSON with validation.
 */
class HomepageSectionResource extends BaseResource
{
    protected static ?string $model = HomepageSection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Website Management';

    protected static ?string $navigationLabel = 'Homepage Sections';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('Copy')->columns(2)->schema([
                TextInput::make('key')->disabled()->dehydrated(false)->helperText('Identifies the section layout; cannot be changed.'),
                Toggle::make('is_active')->label('Visible on the homepage')->inline(false),
                TextInput::make('subtitle')->label('Eyebrow / subtitle')->maxLength(200),
                TextInput::make('title')->maxLength(200),
                Textarea::make('body')->rows(4)->maxLength(2000)->columnSpanFull(),
            ]),
            Section::make('Structured content')->collapsible()->schema([
                self::jsonEditor('content')->helperText('Cards, steps and buttons for this section. Keep the existing structure; invalid JSON is rejected.'),
            ]),
            Translatable::section([
                'subtitle' => TextInput::make('ms_subtitle')->label('Eyebrow / subtitle')->maxLength(200),
                'title' => TextInput::make('ms_title')->label('Title')->maxLength(200),
                'body' => Textarea::make('ms_body')->label('Body')->rows(4)->maxLength(2000),
                'content' => self::jsonEditor('ms_content')->label('Structured content (Bahasa Melayu)'),
            ]),
        ]);
    }

    public static function jsonEditor(string $name): CodeEditor
    {
        return CodeEditor::make($name)
            ->language(Language::Json)
            ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $state)
            ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode($state, true) : null)
            ->rule(fn () => function (string $attribute, mixed $value, Closure $fail): void {
                if (filled($value) && ! is_array(json_decode((string) $value, true))) {
                    $fail('This is not valid JSON.');
                }
            });
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('sort_order')->label('#'),
                TextColumn::make('title')->description(fn (HomepageSection $record) => $record->key)->wrap(),
                ToggleColumn::make('is_active')->label('Visible'),
                TextColumn::make('updated_at')->label('Updated')->since(),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHomepageSections::route('/'),
            'edit' => EditHomepageSection::route('/{record}/edit'),
        ];
    }
}
