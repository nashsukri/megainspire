<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum PaymentMethod: string implements HasIcon, HasLabel
{
    case Cash = 'cash';
    case DebitCard = 'debit_card';
    case CreditCard = 'credit_card';
    case BankTransfer = 'bank_transfer';
    case EWallet = 'e_wallet';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Cash',
            self::DebitCard => 'Debit card',
            self::CreditCard => 'Credit card',
            self::BankTransfer => 'Bank transfer / DuitNow',
            self::EWallet => 'E-wallet',
            self::Other => 'Other',
        };
    }

    public function shortLabel(): string
    {
        return $this === self::BankTransfer ? 'Bank transfer' : $this->getLabel();
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Cash => Heroicon::OutlinedBanknotes,
            self::DebitCard, self::CreditCard => Heroicon::OutlinedCreditCard,
            self::BankTransfer => Heroicon::OutlinedBuildingLibrary,
            self::EWallet => Heroicon::OutlinedDevicePhoneMobile,
            self::Other => Heroicon::OutlinedEllipsisHorizontalCircle,
        };
    }
}
