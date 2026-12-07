<?php

namespace App\Modules\Crm\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum InquiryStatus: string implements HasColor, HasLabel
{
    case New = 'new';
    case Assigned = 'assigned';
    case Contacted = 'contacted';
    case Qualified = 'qualified';
    case Consultation = 'consultation';
    case ProposalPreparation = 'proposal_preparation';
    case QuotationSent = 'quotation_sent';
    case Confirmed = 'confirmed';
    case Lost = 'lost';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Assigned => __('Assigned'),
            self::Contacted => __('Contacted'),
            self::Qualified => __('Qualified'),
            self::Consultation => __('Consultation'),
            self::ProposalPreparation => __('Proposal Preparation'),
            self::QuotationSent => __('Quotation Sent'),
            self::Confirmed => __('Confirmed'),
            self::Lost => __('Lost'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::Assigned => 'primary',
            self::Contacted => 'primary',
            self::Qualified => 'primary',
            self::Consultation => 'warning',
            self::ProposalPreparation => 'warning',
            self::QuotationSent => 'warning',
            self::Confirmed => 'success',
            self::Lost => 'danger',
            self::Cancelled => 'gray',
        };
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }

    /** Statuses that end the sales cycle. */
    public function isClosed(): bool
    {
        return in_array($this, [self::Confirmed, self::Lost, self::Cancelled], true);
    }

    /** @return list<self> */
    public static function open(): array
    {
        return array_values(array_filter(self::cases(), fn (self $s) => ! $s->isClosed()));
    }
}
