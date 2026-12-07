<?php

namespace App\Modules\Events\Enums;

use Filament\Support\Contracts\HasLabel;

enum BclLinkType: string implements HasLabel
{
    case Registration = 'registration';
    case Ticket = 'ticket';
    case Payment = 'payment';
    case Consultation = 'consultation';
    case ParticipantAccess = 'participant_access';
    case Certificate = 'certificate';

    public function getLabel(): string
    {
        return match ($this) {
            self::Registration => __('Event Registration'),
            self::Ticket => __('Ticket Purchase'),
            self::Payment => __('Payment Link'),
            self::Consultation => __('Consultation Booking'),
            self::ParticipantAccess => __('Participant Access'),
            self::Certificate => __('Certificate Access'),
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
