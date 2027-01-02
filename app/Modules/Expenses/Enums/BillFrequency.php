<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasLabel;

/** How often a commitment returns. The value is the number of months between two payments, and divides a year. */
enum BillFrequency: int implements HasLabel
{
    case Monthly = 1;
    case Quarterly = 3;
    case HalfYearly = 6;
    case Yearly = 12;

    /** Days of extra warning for large, easily forgotten bills such as insurance. */
    public const EARLY_NOTICE = 30;

    public function getLabel(): string
    {
        return match ($this) {
            self::Monthly => 'Every month',
            self::Quarterly => 'Every 3 months',
            self::HalfYearly => 'Every 6 months',
            self::Yearly => 'Every year',
        };
    }

    public function hasEarlyNotice(): bool
    {
        return $this->value >= self::HalfYearly->value;
    }
}
