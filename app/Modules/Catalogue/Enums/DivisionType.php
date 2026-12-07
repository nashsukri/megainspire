<?php

namespace App\Modules\Catalogue\Enums;

use Filament\Support\Contracts\HasLabel;

enum DivisionType: string implements HasLabel
{
    case Core = 'core';
    case Supporting = 'supporting';

    public function getLabel(): string
    {
        return match ($this) {
            self::Core => __('Core Business'),
            self::Supporting => __('Supporting Service'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
