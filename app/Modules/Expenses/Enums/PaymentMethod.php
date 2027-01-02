<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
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
}
