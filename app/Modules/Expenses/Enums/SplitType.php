<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasLabel;

/** How two companies share a commitment. */
enum SplitType: string implements HasLabel
{
    case Half = 'half';
    case Turns = 'turns';

    public function getLabel(): string
    {
        return match ($this) {
            self::Half => 'Half each, every time',
            self::Turns => 'Take turns',
        };
    }
}
