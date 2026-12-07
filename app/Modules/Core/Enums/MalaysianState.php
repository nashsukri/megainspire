<?php

namespace App\Modules\Core\Enums;

use Filament\Support\Contracts\HasLabel;

enum MalaysianState: string implements HasLabel
{
    case Johor = 'johor';
    case Kedah = 'kedah';
    case Kelantan = 'kelantan';
    case Melaka = 'melaka';
    case NegeriSembilan = 'negeri_sembilan';
    case Pahang = 'pahang';
    case Perak = 'perak';
    case Perlis = 'perlis';
    case PulauPinang = 'pulau_pinang';
    case Sabah = 'sabah';
    case Sarawak = 'sarawak';
    case Selangor = 'selangor';
    case Terengganu = 'terengganu';
    case KualaLumpur = 'kuala_lumpur';
    case Labuan = 'labuan';
    case Putrajaya = 'putrajaya';

    public function getLabel(): string
    {
        return match ($this) {
            self::Johor => __('Johor'),
            self::Kedah => __('Kedah'),
            self::Kelantan => __('Kelantan'),
            self::Melaka => __('Melaka'),
            self::NegeriSembilan => __('Negeri Sembilan'),
            self::Pahang => __('Pahang'),
            self::Perak => __('Perak'),
            self::Perlis => __('Perlis'),
            self::PulauPinang => __('Pulau Pinang'),
            self::Sabah => __('Sabah'),
            self::Sarawak => __('Sarawak'),
            self::Selangor => __('Selangor'),
            self::Terengganu => __('Terengganu'),
            self::KualaLumpur => __('W.P. Kuala Lumpur'),
            self::Labuan => __('W.P. Labuan'),
            self::Putrajaya => __('W.P. Putrajaya'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
