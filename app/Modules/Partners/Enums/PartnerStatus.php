<?php

namespace App\Modules\Partners\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum PartnerStatus: string implements HasColor, HasLabel
{
    case PendingReview = 'pending_review';
    case UnderVerification = 'under_verification';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function getLabel(): string
    {
        return match ($this) {
            self::PendingReview => __('Pending Review'),
            self::UnderVerification => __('Under Verification'),
            self::Approved => __('Approved'),
            self::Rejected => __('Rejected'),
            self::Suspended => __('Suspended'),
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::PendingReview => 'info',
            self::UnderVerification => 'warning',
            self::Approved => 'success',
            self::Rejected => 'danger',
            self::Suspended => 'gray',
        };
    }

    /**
     * Review workflow. Rejected applications can be reopened for review;
     * suspended partners can be reinstated or rejected.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::PendingReview => [self::UnderVerification, self::Approved, self::Rejected],
            self::UnderVerification => [self::Approved, self::Rejected, self::PendingReview],
            self::Approved => [self::Suspended],
            self::Suspended => [self::Approved, self::Rejected],
            self::Rejected => [self::PendingReview],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /** A reason is mandatory for negative decisions (kept in history and shown to reviewers). */
    public function requiresRemarks(): bool
    {
        return in_array($this, [self::Rejected, self::Suspended], true);
    }

    /** Statuses awaiting a reviewer's decision. */
    public static function pending(): array
    {
        return [self::PendingReview, self::UnderVerification];
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
