<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExpenseCategory: string implements HasLabel
{
    case Groceries = 'groceries';
    case Meals = 'meals';
    case Transport = 'transport';
    case Travel = 'travel';
    case Rent = 'rent';
    case Utilities = 'utilities';
    case PhoneInternet = 'phone_internet';
    case Health = 'health';
    case Family = 'family';
    case Shopping = 'shopping';
    case Entertainment = 'entertainment';
    case Education = 'education';
    case Donations = 'donations';
    case OfficeSupplies = 'office_supplies';
    case Equipment = 'equipment';
    case Stock = 'stock';
    case Contractors = 'contractors';
    case Staff = 'staff';
    case Marketing = 'marketing';
    case Software = 'software';
    case ProfessionalFees = 'professional_fees';
    case TaxLicences = 'tax_licences';
    case BankFees = 'bank_fees';
    case Insurance = 'insurance';
    case Loans = 'loans';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Groceries => 'Groceries',
            self::Meals => 'Food & drinks',
            self::Transport => 'Fuel, parking & transport',
            self::Travel => 'Travel & accommodation',
            self::Rent => 'Rent & housing',
            self::Utilities => 'Electricity & water',
            self::PhoneInternet => 'Phone & internet',
            self::Health => 'Health',
            self::Family => 'Family & children',
            self::Shopping => 'Shopping',
            self::Entertainment => 'Entertainment',
            self::Education => 'Education & training',
            self::Donations => 'Zakat & donations',
            self::OfficeSupplies => 'Office supplies',
            self::Equipment => 'Equipment',
            self::Stock => 'Stock & materials',
            self::Contractors => 'Suppliers & contractors',
            self::Staff => 'Staff costs',
            self::Marketing => 'Marketing',
            self::Software => 'Software & subscriptions',
            self::ProfessionalFees => 'Professional fees',
            self::TaxLicences => 'Tax & licences',
            self::BankFees => 'Bank fees',
            self::Insurance => 'Insurance',
            self::Loans => 'Loans & instalments',
            self::Other => 'Other',
        };
    }

    /** @return list<self> the categories offered for personal or for company expenses, in display order */
    public static function for(bool $company): array
    {
        return $company
            ? [
                self::Transport, self::Meals, self::Travel, self::OfficeSupplies, self::Equipment, self::Stock, self::Contractors,
                self::Staff, self::Marketing, self::Software, self::Rent, self::Utilities, self::PhoneInternet,
                self::ProfessionalFees, self::Education, self::TaxLicences, self::BankFees, self::Insurance, self::Loans,
                self::Donations, self::Other,
            ]
            : [
                self::Groceries, self::Meals, self::Transport, self::Shopping, self::Rent, self::Utilities,
                self::PhoneInternet, self::Health, self::Family, self::Education, self::Entertainment, self::Travel,
                self::Software, self::Insurance, self::Loans, self::TaxLicences, self::Donations, self::Other,
            ];
    }

    /** @return array<string, string> value => label */
    public static function options(bool $company): array
    {
        return collect(self::for($company))->mapWithKeys(fn (self $case) => [$case->value => $case->getLabel()])->all();
    }
}
