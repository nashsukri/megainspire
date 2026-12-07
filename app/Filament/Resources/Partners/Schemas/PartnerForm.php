<?php

namespace App\Filament\Resources\Partners\Schemas;

use App\Modules\Core\Enums\MalaysianState;
use App\Modules\Partners\Enums\ApplicantType;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Corrections to an application's details. Status, consents and documents are not editable here:
 * status follows the review workflow, consent belongs to the applicant, documents are evidence.
 */
class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(2)->components([
            Section::make('Applicant')->columns(2)->schema([
                Select::make('applicant_type')->options(ApplicantType::class)->required(),
                TextInput::make('name')->label('Full name / company name')->required()->maxLength(200),
                TextInput::make('ssm_registration_no')->label('SSM registration no.')->maxLength(40),
                TextInput::make('contact_person')->required()->maxLength(150),
                TextInput::make('email')->email()->required()->maxLength(190),
                TextInput::make('phone')->tel()->required()->maxLength(20),
                TextInput::make('website')->url()->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('Address')->columns(3)->schema([
                Textarea::make('address')->required()->maxLength(500)->columnSpanFull(),
                Select::make('state')->options(MalaysianState::class)->required()->searchable(),
                TextInput::make('district')->maxLength(100),
                TextInput::make('postcode')->maxLength(5),
            ]),
            Section::make('Services & coverage')->columnSpanFull()->schema([
                CheckboxList::make('categories')
                    ->relationship('categories', 'name', fn ($query) => $query->orderBy('sort_order'))
                    ->columns(3)
                    ->required(),
                CheckboxList::make('coverage_areas')
                    ->options(MalaysianState::options())
                    ->columns(4)
                    ->bulkToggleable()
                    ->required(),
                Textarea::make('company_profile')->label('About the services')->rows(5)->maxLength(5000),
            ]),
            Section::make('Internal')->columnSpanFull()->schema([
                Textarea::make('internal_notes')->rows(4)->maxLength(5000)
                    ->helperText('Visible to InspireONE staff only.'),
            ]),
        ]);
    }
}
