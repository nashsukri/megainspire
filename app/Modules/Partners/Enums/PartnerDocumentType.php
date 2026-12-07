<?php

namespace App\Modules\Partners\Enums;

use Filament\Support\Contracts\HasLabel;

enum PartnerDocumentType: string implements HasLabel
{
    case CompanyProfile = 'company_profile';
    case Portfolio = 'portfolio';
    case RateCard = 'rate_card';
    case Supporting = 'supporting';

    public function getLabel(): string
    {
        return match ($this) {
            self::CompanyProfile => __('Company Profile'),
            self::Portfolio => __('Portfolio'),
            self::RateCard => __('Rate Card'),
            self::Supporting => __('Supporting Document'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
