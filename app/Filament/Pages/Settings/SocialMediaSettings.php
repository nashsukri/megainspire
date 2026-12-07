<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class SocialMediaSettings extends SettingsPage
{
    protected static array $groups = ['social'];

    protected static ?string $navigationLabel = 'Social Media Links';

    protected static ?string $title = 'Social Media Links';

    protected static ?string $slug = 'settings/social-media';

    protected static ?int $navigationSort = 30;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShare;

    protected function fields(): array
    {
        $field = fn (string $key, string $label) => TextInput::make("social.{$key}")->label($label)
            ->url()->rule('starts_with:https://')->maxLength(300)->placeholder('https://');

        return [
            Section::make('Official profiles')
                ->description('Only add official Mega Inspire accounts. Empty links are hidden on the website.')
                ->columns(2)
                ->schema([
                    $field('facebook', 'Facebook'), $field('instagram', 'Instagram'), $field('linkedin', 'LinkedIn'),
                    $field('tiktok', 'TikTok'), $field('youtube', 'YouTube'), $field('x', 'X (Twitter)'),
                ]),
        ];
    }
}
