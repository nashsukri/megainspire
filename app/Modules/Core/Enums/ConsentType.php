<?php

namespace App\Modules\Core\Enums;

use Filament\Support\Contracts\HasLabel;

enum ConsentType: string implements HasLabel
{
    case PrivacyPolicy = 'privacy_policy';
    case Terms = 'terms';
    case Marketing = 'marketing';
    case PublicListing = 'public_listing';

    public function getLabel(): string
    {
        return match ($this) {
            self::PrivacyPolicy => __('Privacy Policy'),
            self::Terms => __('Terms & Conditions'),
            self::Marketing => __('Marketing Communications'),
            self::PublicListing => __('Public Listing'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
