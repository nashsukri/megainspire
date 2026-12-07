<?php

namespace App\Modules\Events\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum RegistrationStatus: string implements HasColor, HasLabel
{
    case ComingSoon = 'coming_soon';
    case Open = 'open';
    case Closed = 'closed';
    case SoldOut = 'sold_out';

    public function getLabel(): string
    {
        return match ($this) {
            self::ComingSoon => __('Coming Soon'),
            self::Open => __('Registration Open'),
            self::Closed => __('Registration Closed'),
            self::SoldOut => __('Sold Out'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::ComingSoon => 'gray',
            self::Open => 'success',
            self::Closed => 'danger',
            self::SoldOut => 'warning',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
