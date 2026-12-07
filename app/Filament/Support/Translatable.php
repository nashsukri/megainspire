<?php

namespace App\Filament\Support;

use Filament\Forms\Components\Field;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Model;

/**
 * Bahasa Melayu fields for models using HasTranslations. Each field reads and writes its own
 * cms_translations row, so resource pages need no extra code. Empty = fall back to English.
 *
 *   Translatable::section([
 *       'title' => TextInput::make('ms_title')->label('Title'),
 *   ])
 */
final class Translatable
{
    public const LOCALE = 'ms';

    /** @param array<string, Field> $fields attribute => field (the field name must not be a model column) */
    public static function section(array $fields, string $heading = 'Bahasa Melayu'): Section
    {
        return Section::make($heading)
            ->description('Optional. Leave a field empty to show the English text on the Bahasa Melayu site.')
            ->icon('heroicon-o-language')
            ->collapsible()
            ->collapsed(fn (?Model $record) => $record === null)
            ->columnSpanFull()
            ->schema(array_map(
                fn (string $attribute, Field $field) => self::field($field, $attribute),
                array_keys($fields),
                array_values($fields),
            ));
    }

    public static function field(Field $field, string $attribute): Field
    {
        return $field
            ->dehydrated(false)
            ->loadStateFromRelationshipsUsing(function (Field $component, ?Model $record) use ($attribute): void {
                $component->state($record?->storedTranslation($attribute, self::LOCALE));
            })
            ->saveRelationshipsUsing(function (Model $record, mixed $state) use ($attribute): void {
                if (is_array($state)) {
                    $state = $field instanceof RichEditor ? RichContentRenderer::make($state)->toHtml() : json_encode($state);
                }
                $record->setTranslation($attribute, self::LOCALE, $state);
            });
    }
}
