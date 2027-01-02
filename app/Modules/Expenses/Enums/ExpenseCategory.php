<?php

namespace App\Modules\Expenses\Enums;

use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

enum ExpenseCategory: string implements HasIcon, HasLabel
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

    /** One word for the small tiles in forms. */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Meals => 'Food',
            self::Transport => 'Transport',
            self::Travel => 'Travel',
            self::Rent => 'Rent',
            self::Utilities => 'Utilities',
            self::PhoneInternet => 'Phone',
            self::Family => 'Family',
            self::Entertainment => 'Leisure',
            self::Education => 'Training',
            self::Donations => 'Zakat',
            self::OfficeSupplies => 'Office',
            self::Stock => 'Stock',
            self::Contractors => 'Suppliers',
            self::Staff => 'Staff',
            self::Software => 'Software',
            self::ProfessionalFees => 'Pro fees',
            self::TaxLicences => 'Tax',
            self::Loans => 'Loans',
            default => $this->getLabel(),
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Groceries => Heroicon::OutlinedShoppingCart,
            self::Meals => Heroicon::OutlinedCake,
            self::Transport => Heroicon::OutlinedTruck,
            self::Travel => Heroicon::OutlinedPaperAirplane,
            self::Rent => Heroicon::OutlinedHomeModern,
            self::Utilities => Heroicon::OutlinedBolt,
            self::PhoneInternet => Heroicon::OutlinedWifi,
            self::Health => Heroicon::OutlinedHeart,
            self::Family => Heroicon::OutlinedUserGroup,
            self::Shopping => Heroicon::OutlinedShoppingBag,
            self::Entertainment => Heroicon::OutlinedFilm,
            self::Education => Heroicon::OutlinedAcademicCap,
            self::Donations => Heroicon::OutlinedGift,
            self::OfficeSupplies => Heroicon::OutlinedPaperClip,
            self::Equipment => Heroicon::OutlinedWrenchScrewdriver,
            self::Stock => Heroicon::OutlinedCube,
            self::Contractors => Heroicon::OutlinedBriefcase,
            self::Staff => Heroicon::OutlinedIdentification,
            self::Marketing => Heroicon::OutlinedMegaphone,
            self::Software => Heroicon::OutlinedComputerDesktop,
            self::ProfessionalFees => Heroicon::OutlinedScale,
            self::TaxLicences => Heroicon::OutlinedDocumentCheck,
            self::BankFees => Heroicon::OutlinedBuildingLibrary,
            self::Insurance => Heroicon::OutlinedShieldCheck,
            self::Loans => Heroicon::OutlinedCalendarDays,
            self::Other => Heroicon::OutlinedEllipsisHorizontalCircle,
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
