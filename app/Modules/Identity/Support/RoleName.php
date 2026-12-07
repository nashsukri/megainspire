<?php

namespace App\Modules\Identity\Support;

enum RoleName: string
{
    case SuperAdmin = 'super_admin';
    case Management = 'management';
    case Administrator = 'administrator';
    case SalesCrmOfficer = 'sales_crm_officer';
    case EventConsultant = 'event_consultant';
    case ProjectCoordinator = 'project_coordinator';
    case FinanceOfficer = 'finance_officer';
    case Customer = 'customer';
    case Partner = 'partner';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Management => 'Management',
            self::Administrator => 'Administrator',
            self::SalesCrmOfficer => 'Sales & CRM Officer',
            self::EventConsultant => 'Event Consultant',
            self::ProjectCoordinator => 'Project Coordinator',
            self::FinanceOfficer => 'Finance Officer',
            self::Customer => 'Customer',
            self::Partner => 'Partner',
        };
    }

    /** Internal staff roles that may use the InspireONE admin panel. @return list<string> */
    public static function staff(): array
    {
        return array_values(array_map(
            fn (self $r) => $r->value,
            array_filter(self::cases(), fn (self $r) => ! in_array($r, [self::Customer, self::Partner], true)),
        ));
    }
}
