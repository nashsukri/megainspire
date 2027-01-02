<?php

namespace App\Modules\Identity\Support;

/**
 * Phase 1 operational permissions and the role → permission matrix.
 * Super Admin bypasses all checks through Gate::before (see AppServiceProvider).
 * Customer and Partner roles intentionally have no permissions yet (future portals).
 */
final class PermissionCatalogue
{
    /** @return array<string, string> permission => description */
    public static function permissions(): array
    {
        return [
            'dashboard.view' => 'Access the InspireONE dashboard',
            'content.view' => 'View website content (pages, sections, banners, media, testimonials)',
            'content.manage' => 'Create, edit and delete website content',
            'catalogue.manage' => 'Manage business divisions, service categories and services',
            'portfolio.view' => 'View portfolio projects',
            'portfolio.manage' => 'Create, edit and publish portfolio projects',
            'inquiries.view_any' => 'View all customer inquiries',
            'inquiries.view_assigned' => 'View inquiries assigned to me',
            'inquiries.update' => 'Update inquiries, status and follow-up records',
            'inquiries.assign' => 'Assign inquiries to staff',
            'inquiries.delete' => 'Delete inquiries',
            'customers.view' => 'View the customer database',
            'customers.manage' => 'Create and edit customers and organisations',
            'contact_messages.manage' => 'Manage website contact messages',
            'partners.view' => 'View partner applications and partners',
            'partners.review' => 'Verify, approve, reject and suspend partners',
            'partners.manage' => 'Edit partner records and categories',
            'partner_documents.download' => 'Download confidential partner documents',
            'events.view' => 'View events',
            'events.manage' => 'Create, edit and publish events and BCL links',
            'expenses.use' => 'Record personal expenses, and expenses of companies I belong to',
            'expenses.manage_companies' => 'Set up companies and who can use them in the expense tracker',
            'settings.manage' => 'Manage company, contact, branding, BCL and legal settings',
            'users.manage' => 'Manage staff user accounts',
            'roles.manage' => 'Manage roles and permissions',
            'audit_logs.view' => 'View audit logs',
        ];
    }

    /** @return array<string, list<string>> role => permissions */
    public static function matrix(): array
    {
        $all = array_keys(self::permissions());

        return [
            RoleName::SuperAdmin->value => $all,
            RoleName::Administrator->value => array_values(array_diff($all, ['roles.manage'])),
            RoleName::Management->value => [
                'dashboard.view', 'content.view', 'portfolio.view', 'inquiries.view_any', 'inquiries.assign',
                'customers.view', 'partners.view', 'partners.review', 'partner_documents.download',
                'events.view', 'audit_logs.view',
                'expenses.use', 'expenses.manage_companies',
            ],
            RoleName::SalesCrmOfficer->value => [
                'dashboard.view', 'inquiries.view_any', 'inquiries.update', 'inquiries.assign',
                'customers.view', 'customers.manage', 'contact_messages.manage', 'events.view', 'partners.view',
                'expenses.use',
            ],
            RoleName::EventConsultant->value => [
                'dashboard.view', 'inquiries.view_assigned', 'inquiries.update', 'customers.view',
                'partners.view', 'events.view', 'portfolio.view',
                'expenses.use',
            ],
            RoleName::ProjectCoordinator->value => [
                'dashboard.view', 'inquiries.view_assigned', 'partners.view', 'partner_documents.download',
                'events.view', 'events.manage', 'portfolio.view', 'portfolio.manage',
                'expenses.use',
            ],
            RoleName::FinanceOfficer->value => [
                'dashboard.view', 'inquiries.view_any', 'customers.view', 'partners.view',
                'partner_documents.download', 'events.view',
                'expenses.use', 'expenses.manage_companies',
            ],
            RoleName::Customer->value => [],
            RoleName::Partner->value => [],
        ];
    }
}
