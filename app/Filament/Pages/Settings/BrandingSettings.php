<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class BrandingSettings extends SettingsPage
{
    protected static array $groups = ['branding'];

    protected static ?string $navigationLabel = 'Branding';

    protected static ?string $title = 'Branding';

    protected static ?string $slug = 'settings/branding';

    protected static ?int $navigationSort = 40;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected function fields(): array
    {
        $upload = fn (string $key, string $label) => FileUpload::make("branding.{$key}")->label($label)
            ->disk('public')->directory('branding')->visibility('public')->maxSize(2048);

        return [
            Section::make('Logos')->description('PNG or WebP (SVG uploads are not accepted for security). Until a logo is uploaded the website shows the interim text logo.')->columns(2)->schema([
                $upload('logo_path', 'Logo (light backgrounds)')->acceptedFileTypes(['image/png', 'image/webp']),
                $upload('logo_dark_path', 'Logo (dark backgrounds)')->acceptedFileTypes(['image/png', 'image/webp']),
            ]),
            Section::make('Sharing')->columns(2)->schema([
                $upload('og_image_path', 'Social sharing image')->image()->helperText('1200 × 630 px recommended.'),
                $upload('favicon_path', 'Favicon')->acceptedFileTypes(['image/png'])->maxSize(256),
            ]),
        ];
    }
}
