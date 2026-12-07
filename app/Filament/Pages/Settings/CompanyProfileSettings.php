<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class CompanyProfileSettings extends SettingsPage
{
    protected static array $groups = ['company', 'seo'];

    protected static ?string $navigationLabel = 'Company Profile';

    protected static ?string $title = 'Company Profile';

    protected static ?string $slug = 'settings/company-profile';

    protected static ?int $navigationSort = 10;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected function fields(): array
    {
        return [
            Section::make('Company')->columns(2)->schema([
                TextInput::make('company.legal_name')->label('Legal name')->required()->maxLength(200),
                TextInput::make('company.brand_name')->label('Brand name')->required()->maxLength(100),
                TextInput::make('company.registration_no')->label('SSM registration no.')->maxLength(60)
                    ->helperText('Shown in the footer once provided. Leave empty until confirmed.'),
                TextInput::make('company.country')->maxLength(60),
                TextInput::make('company.tagline')->maxLength(200),
                TextInput::make('company.philosophy')->maxLength(200),
                TextInput::make('company.pillars')->label('Pillars')->maxLength(200),
                TextInput::make('company.domain')->label('Website address')->url()->maxLength(200),
                Textarea::make('company.description')->label('Short description')->rows(3)->maxLength(600)->columnSpanFull()
                    ->helperText('Used in the footer and as the organisation description.'),
            ]),
            Section::make('Search engine defaults')->schema([
                TextInput::make('seo.default_title')->label('Default page title')->maxLength(70),
                Textarea::make('seo.default_description')->label('Default meta description')->rows(2)->maxLength(160),
            ]),
        ];
    }
}
