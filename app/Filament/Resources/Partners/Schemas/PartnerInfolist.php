<?php

namespace App\Filament\Resources\Partners\Schemas;

use App\Filament\Support\ContactButtons;
use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Models\Partner;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PartnerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make('Application')->columnSpan(2)->columns(2)->schema([
                ContactButtons::make(),
                TextEntry::make('reference_no')->label('Reference')->copyable()->weight('bold'),
                TextEntry::make('status')->badge(),
                TextEntry::make('applicant_type'),
                TextEntry::make('created_at')->label('Submitted')->dateTime('j M Y, g:i a'),
                TextEntry::make('name')->label('Full name / company name'),
                TextEntry::make('ssm_registration_no')->label('SSM registration no.')->placeholder('—'),
                TextEntry::make('contact_person'),
                TextEntry::make('email')->copyable(),
                TextEntry::make('phone')->copyable(),
                TextEntry::make('website')->url(fn (?string $state) => $state)->openUrlInNewTab()->placeholder('—'),
            ]),
            Section::make('Review')->columnSpan(1)->schema([
                TextEntry::make('reviewer.name')->label('Last reviewed by')->placeholder('Not reviewed yet'),
                TextEntry::make('reviewed_at')->dateTime('j M Y, g:i a')->placeholder('—'),
                TextEntry::make('approved_at')->dateTime('j M Y')->placeholder('—'),
                TextEntry::make('rejection_reason')->placeholder('—')->visible(fn (Partner $record) => filled($record->rejection_reason)),
                IconEntry::make('public_listing_consent')->label('Consented to public listing')->boolean(),
                IconEntry::make('is_publicly_listed')->label('Shown in Partner Network')->boolean(),
            ]),
            Section::make('Address & coverage')->columnSpan(2)->columns(3)->schema([
                TextEntry::make('address')->columnSpanFull(),
                TextEntry::make('state'),
                TextEntry::make('district')->placeholder('—'),
                TextEntry::make('postcode')->placeholder('—'),
                TextEntry::make('coverage_areas')->columnSpanFull()->badge()
                    ->formatStateUsing(fn (string $state) => MalaysianState::tryFrom($state)?->getLabel() ?? $state),
            ]),
            Section::make('Services')->columnSpan(1)->schema([
                TextEntry::make('categories.name')->label('Categories')->badge(),
            ]),
            Section::make('About the services')->columnSpanFull()->collapsible()->schema([
                TextEntry::make('company_profile')->hiddenLabel()->placeholder('Not provided')->prose(),
            ]),
            Section::make('Internal notes')->columnSpanFull()->collapsible()
                ->visible(fn (Partner $record) => filled($record->internal_notes))
                ->schema([TextEntry::make('internal_notes')->hiddenLabel()]),
        ]);
    }
}
