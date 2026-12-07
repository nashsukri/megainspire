<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class ContactSettings extends SettingsPage
{
    protected static array $groups = ['contact'];

    protected static ?string $navigationLabel = 'Contact Information';

    protected static ?string $title = 'Contact Information';

    protected static ?string $slug = 'settings/contact';

    protected static ?int $navigationSort = 20;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhone;

    protected function fields(): array
    {
        return [
            Section::make('Public contact details')->description('Shown in the header, footer, contact page and structured data.')->columns(2)->schema([
                TextInput::make('contact.email')->label('Email')->email()->maxLength(190),
                TextInput::make('contact.phone')->label('Phone')->tel()->maxLength(30),
                TextInput::make('contact.whatsapp')->label('WhatsApp number')->maxLength(20)
                    ->regex('/^\+?[0-9 \-]{8,20}$/')->helperText('International format, e.g. +60 12-345 6789.'),
                TextInput::make('contact.business_hours')->label('Business hours')->maxLength(120),
                Textarea::make('contact.whatsapp_message')->label('WhatsApp pre-filled message')->rows(2)->maxLength(300)->columnSpanFull(),
                Textarea::make('contact.address')->label('Address')->rows(3)->maxLength(500),
                TextInput::make('contact.map_url')->label('Map link')->url()->maxLength(500)
                    ->helperText('e.g. a Google Maps share link (opened in a new tab; not embedded).'),
            ]),
        ];
    }

    protected function mutateBeforeSave(string $group, array $values): array
    {
        if (filled($values['whatsapp'] ?? null)) {
            $values['whatsapp'] = preg_replace('/[^0-9+]/', '', $values['whatsapp']);
        }

        return $values;
    }
}
