<?php

namespace App\Modules\Crm\Enums;

use Filament\Support\Contracts\HasLabel;

enum BudgetRange: string implements HasLabel
{
    case Below10k = 'below_10k';
    case Range10k30k = '10k_30k';
    case Range30k50k = '30k_50k';
    case Range50k100k = '50k_100k';
    case Range100k250k = '100k_250k';
    case Above250k = 'above_250k';
    case Undecided = 'undecided';

    public function getLabel(): string
    {
        return match ($this) {
            self::Below10k => __('Below RM10,000'),
            self::Range10k30k => __('RM10,000 – RM30,000'),
            self::Range30k50k => __('RM30,000 – RM50,000'),
            self::Range50k100k => __('RM50,000 – RM100,000'),
            self::Range100k250k => __('RM100,000 – RM250,000'),
            self::Above250k => __('Above RM250,000'),
            self::Undecided => __('Not decided yet'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
