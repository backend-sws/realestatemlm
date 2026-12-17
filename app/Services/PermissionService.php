<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PermissionService
{
    /**
     * Granular CRUD + action keys supported independently per module.
     *
     * @var array<string, string>
     */
    public const MODULE_ACTIONS = [
        'view' => 'View',
        'create' => 'Create',
        'edit' => 'Edit',
        'delete' => 'Delete',
        'approve' => 'Approve / Verify',
        'export' => 'Export / Print',
    ];

    /**
     * Special global high-risk action keys.
     *
     * @var array<int, string>
     */
    public const SPECIAL_BUTTON_KEYS = [
        'btn.payout_authorize',
        'btn.reverse',
        'btn.impersonate',
    ];

    /**
     * @var array<string, array<string, bool>>
     */
    private static array $roleCache = [];

    /**
     * @var array<int, array<string, bool>>
     */
    private static array $userOverrideCache = [];

    private static ?bool $tablesReady = null;

    /**
     * Complete catalog of configurable modules and action buttons.
     *
     * @return array<string, array<string, array{label: string, description: string}>>
     */
    public static function catalog(): array
    {
        return [
            'modules' => [
                'module.settings' => [
                    'label' => 'Master & Policy Settings',
                    'description' => 'Company Policy, Rank Slabs, ID & Code Series, Sidebar Theme, Branding & Roles.',
                ],
                'module.leads' => [
                    'label' => 'Lead Management',
                    'description' => 'Lead Categories, Sources, Add Lead, Lead Report & Follow-Up Report.',
                ],
                'module.associates' => [
                    'label' => 'Associate Management',
                    'description' => 'Add Associate, Reports, KYC Review, Direct/Downline, Treeview, Login & Rank.',
                ],
                'module.advance' => [
                    'label' => 'Advance Management',
                    'description' => 'Advance Payment, Advance Repayment & Associate Ledger.',
                ],
                'module.customers' => [
                    'label' => 'Customer Management',
                    'description' => 'Add Customer, Customer Report, Profile Lock & Login Report.',
                ],
                'module.plots' => [
                    'label' => 'Plot Management & Availability',
                    'description' => 'PLC, Projects, Blocks, Plots, Land Subdivision, Plot Hold & Layout Map.',
                ],
                'module.bookings' => [
                    'label' => 'Booking & Flexi Booking',
                    'description' => 'New Booking, Booking List, Payment Entry, Flexi Booking & Reversals.',
                ],
                'module.accounts' => [
                    'label' => 'Accounts, Commissions & Payouts',
                    'description' => 'Generate/Reverse Closing, Expenses, Direct/Level Income, Payout Batches & Reports.',
                ],
                'module.engagement' => [
                    'label' => 'Rewards & Support Hub',
                    'description' => 'Reward Claims, Announcements & Associate/Customer Support Tickets.',
                ],
                'module.cms' => [
                    'label' => 'Website CMS',
                    'description' => 'Public Website Sections, Corridors, Plot Sizes, Gallery, FAQs & Reviews.',
                ],
                'module.users' => [
                    'label' => 'Users & Impersonate',
                    'description' => 'Staff & User Directory, Account Status & Impersonate Login.',
                ],
            ],
            'buttons' => [
                'btn.create' => [
                    'label' => 'Create / Add / Submit Buttons',
                    'description' => 'Controls visibility of "+ Add", "Create", and form Submit buttons.',
                ],
                'btn.edit' => [
                    'label' => 'Edit / Update Buttons',
                    'description' => 'Controls visibility of Edit, Update, and inline modification buttons.',
                ],
                'btn.delete' => [
                    'label' => 'Delete / Cancel / Remove Buttons',
                    'description' => 'Controls visibility of Delete, Cancel, and Remove action buttons.',
                ],
                'btn.approve' => [
                    'label' => 'Approve / Verify / Lock Buttons',
                    'description' => 'Controls KYC Approve/Reject, Sale Verify, Profile Lock, and Reward Approve buttons.',
                ],
                'btn.export' => [
                    'label' => 'Excel / CSV Export & Print Buttons',
                    'description' => 'Controls visibility of Excel/CSV download and Print statement buttons.',
                ],
                'btn.payout_authorize' => [
                    'label' => 'Authorize Payout & Generate Closing',
                    'description' => 'Controls Payout Batch Authorization and Closing Generation actions.',
                ],
                'btn.reverse' => [
                    'label' => 'Reverse Closing & Booking Reversal',
                    'description' => 'Controls Reverse Closing and Cancellation Reversal buttons.',
                ],
                'btn.impersonate' => [
                    'label' => 'Impersonate User Button',
                    'description' => 'Controls visibility of the Impersonate / Login As User button.',
                ],
            ],
            'submodules' => [
                'module.settings' => [
                    'sub.settings.policy' => [
                        'label' => 'Company Policy & Branding',
                        'description' => 'Company name, logo, address, bank accounts, TDS/commission rules & sidebar theme.',
                        'actions' => ['view', 'edit'],
                    ],
                    'sub.settings.slabs' => [
                        'label' => 'Rank Slabs (5%–18%)',
                        'description' => 'Configure associate rank levels, commission percentages & target business.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.settings.logs' => [
                        'label' => 'Activity Logs',
                        'description' => 'View system-wide audit trail of edits, logins, approvals & reversals.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.settings.roles' => [
                        'label' => 'Roles & Permissions',
                        'description' => 'Manage role-wise and user-wise module/submenu permissions.',
                        'actions' => ['view', 'edit'],
                    ],
                ],
                'module.leads' => [
                    'sub.leads.category' => [
                        'label' => 'Lead Category',
                        'description' => 'Create, edit or delete lead categories.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.leads.source' => [
                        'label' => 'Lead Source',
                        'description' => 'Create, edit or delete lead sources (Walk-in, Web, Reference, etc.).',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.leads.create' => [
                        'label' => 'Add Lead',
                        'description' => 'Create new customer leads / inquiries in CRM.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.leads.report' => [
                        'label' => 'Lead Report',
                        'description' => 'View, edit, assign, delete or export leads.',
                        'actions' => ['view', 'edit', 'delete', 'export'],
                    ],
                    'sub.leads.followup' => [
                        'label' => 'Follow-Up Report',
                        'description' => 'View and log scheduled lead follow-ups & site visits.',
                        'actions' => ['view', 'create', 'edit'],
                    ],
                ],
                'module.associates' => [
                    'sub.associates.add' => [
                        'label' => 'Add Associate',
                        'description' => 'Onboard a new associate under a sponsor.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.associates.report' => [
                        'label' => 'Associate Report',
                        'description' => 'View associate list, edit profile, delete mistake entries, change password & export.',
                        'actions' => ['view', 'edit', 'delete', 'export'],
                    ],
                    'sub.associates.kyc' => [
                        'label' => 'Associate KYC Report',
                        'description' => 'View KYC documents and approve or reject associate KYC.',
                        'actions' => ['view', 'approve'],
                    ],
                    'sub.associates.direct_downline' => [
                        'label' => 'Direct Downline',
                        'description' => 'View Level-1 direct team members of any associate.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.associates.downline' => [
                        'label' => 'Downline Report',
                        'description' => 'View multi-level downline team report.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.associates.treeview' => [
                        'label' => 'Treeview Report (Genealogy)',
                        'description' => 'View visual sponsor hierarchy tree & override sponsor.',
                        'actions' => ['view', 'edit'],
                    ],
                    'sub.associates.login_report' => [
                        'label' => 'Associate Login Report',
                        'description' => 'View associate login credentials, status & last login details.',
                        'actions' => ['view', 'edit'],
                    ],
                    'sub.associates.business_report' => [
                        'label' => 'Business Report',
                        'description' => 'View associate self & team business volume report.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.associates.edit_rank' => [
                        'label' => 'Edit Associate Rank',
                        'description' => 'Manually promote or update an associate’s rank slab.',
                        'actions' => ['view', 'edit'],
                    ],
                ],
                'module.advance' => [
                    'sub.advance.payment' => [
                        'label' => 'Advance Payment',
                        'description' => 'Issue advance / loan payments to associates.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.advance.repayment' => [
                        'label' => 'Advance Repayment',
                        'description' => 'Record manual advance repayments from associates.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.advance.ledger' => [
                        'label' => 'Advance Ledger',
                        'description' => 'View associate advance balances, history & statements.',
                        'actions' => ['view', 'export'],
                    ],
                ],
                'module.customers' => [
                    'sub.customers.add' => [
                        'label' => 'Add Customer',
                        'description' => 'Create a new customer buyer profile.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.customers.report' => [
                        'label' => 'Customer Report',
                        'description' => 'View customer directory, edit details, lock profile or delete.',
                        'actions' => ['view', 'edit', 'delete', 'approve', 'export'],
                    ],
                    'sub.customers.login_report' => [
                        'label' => 'Customer Login Report',
                        'description' => 'View customer portal login credentials & reset password.',
                        'actions' => ['view', 'edit'],
                    ],
                ],
                'module.plots' => [
                    'sub.plots.plc' => [
                        'label' => 'Add PLC',
                        'description' => 'Create, edit or delete Preferential Location Charges (PLC).',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.plots.projects' => [
                        'label' => 'Add Project',
                        'description' => 'Create, edit or delete real estate projects / townships.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.plots.blocks' => [
                        'label' => 'Add Block',
                        'description' => 'Create, edit or delete project blocks / sectors.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.plots.add_plot' => [
                        'label' => 'Add Plot',
                        'description' => 'Create single or bulk plots inside a project block.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.plots.report' => [
                        'label' => 'Plot Report',
                        'description' => 'View inventory, edit plot pricing/status, delete unused plots & export.',
                        'actions' => ['view', 'edit', 'delete', 'export'],
                    ],
                    'sub.plots.hold' => [
                        'label' => 'Plot Hold',
                        'description' => 'Place an available plot on temporary hold.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.plots.hold_report' => [
                        'label' => 'Hold Report',
                        'description' => 'View held plots and release holds.',
                        'actions' => ['view', 'edit', 'delete'],
                    ],
                    'sub.plots.layout' => [
                        'label' => 'Project Layout (Map)',
                        'description' => 'View visual plot grid / map across projects.',
                        'actions' => ['view'],
                    ],
                    'sub.plots.availability' => [
                        'label' => 'Plot Availability',
                        'description' => 'View live available/booked/sold plot availability.',
                        'actions' => ['view', 'export'],
                    ],
                ],
                'module.bookings' => [
                    'sub.bookings.new' => [
                        'label' => 'New Booking',
                        'description' => 'Create a new Flexi / Plot booking with discount & initial payment.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.bookings.report' => [
                        'label' => 'Booking Report',
                        'description' => 'View all bookings, edit booking details & export CSV.',
                        'actions' => ['view', 'edit', 'export'],
                    ],
                    'sub.bookings.reverse' => [
                        'label' => 'Reverse Booking',
                        'description' => 'Cancel bookings, process refunds & release plots.',
                        'actions' => ['view', 'delete'],
                    ],
                    'sub.bookings.ledger' => [
                        'label' => 'Booking Ledger',
                        'description' => 'View booking installment ledger & edit booking.',
                        'actions' => ['view', 'edit', 'export'],
                    ],
                    'sub.bookings.receipt' => [
                        'label' => 'Booking & Payment Receipts',
                        'description' => 'View, print & download booking and payment receipts (PDF).',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.bookings.registry' => [
                        'label' => 'Booking & Registry',
                        'description' => 'Record installments (+ Pay), verify registry/sale & cancel bookings.',
                        'actions' => ['view', 'create', 'edit', 'delete', 'approve'],
                    ],
                ],
                'module.accounts' => [
                    'sub.accounts.closing' => [
                        'label' => 'Generate Closing',
                        'description' => 'Generate commission closing & authorize associate payouts.',
                        'actions' => ['view', 'create', 'approve'],
                    ],
                    'sub.accounts.reverse_closing' => [
                        'label' => 'Reverse Closing',
                        'description' => 'Reverse a generated closing batch.',
                        'actions' => ['view', 'delete'],
                    ],
                    'sub.accounts.expense_heads' => [
                        'label' => 'Add Expense Head',
                        'description' => 'Create, edit or delete company expense categories.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.accounts.expenses' => [
                        'label' => 'Add Expense',
                        'description' => 'Record company operational expenses.',
                        'actions' => ['view', 'create'],
                    ],
                    'sub.accounts.expense_report' => [
                        'label' => 'Expense Report',
                        'description' => 'View, delete or export company expense entries.',
                        'actions' => ['view', 'delete', 'export'],
                    ],
                    'sub.accounts.direct_income' => [
                        'label' => 'Direct Income Report',
                        'description' => 'View & export direct commission income report.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.level_income' => [
                        'label' => 'Level Income Report',
                        'description' => 'View & export differential level income report.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.transaction_report' => [
                        'label' => 'Transaction Report',
                        'description' => 'View company cashflow & balance passbook.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.business_report' => [
                        'label' => 'Business Report (Accounts)',
                        'description' => 'View & export overall business volume & sales report.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.commissions' => [
                        'label' => 'Commission Preview & Ledger',
                        'description' => 'Preview commission distribution & view commission ledger.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.bv' => [
                        'label' => 'Business Volume',
                        'description' => 'View associate BV tracking.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.payout_batches' => [
                        'label' => 'Payout Batches',
                        'description' => 'View, authorize & export payout batches.',
                        'actions' => ['view', 'approve', 'export'],
                    ],
                    'sub.accounts.reversals' => [
                        'label' => 'Cancellation Reversals',
                        'description' => 'View & manage commission clawback reversals.',
                        'actions' => ['view', 'export'],
                    ],
                    'sub.accounts.reports' => [
                        'label' => 'Reports & CSV Export',
                        'description' => 'Download consolidated accounting & audit CSV exports.',
                        'actions' => ['view', 'export'],
                    ],
                ],
                'module.engagement' => [
                    'sub.engagement.rewards' => [
                        'label' => 'Rewards & Claims',
                        'description' => 'Create reward tiers and approve/reject associate reward claims.',
                        'actions' => ['view', 'create', 'approve'],
                    ],
                    'sub.engagement.announcements' => [
                        'label' => 'Announcements',
                        'description' => 'Publish, edit or remove portal announcements.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                    'sub.engagement.support' => [
                        'label' => 'Support Tickets',
                        'description' => 'View and reply/resolve associate & customer support tickets.',
                        'actions' => ['view', 'edit'],
                    ],
                ],
                'module.cms' => [
                    'sub.cms.manage' => [
                        'label' => 'Website CMS',
                        'description' => 'Manage landing page content, gallery, FAQs, corridors & inquiries.',
                        'actions' => ['view', 'create', 'edit', 'delete'],
                    ],
                ],
                'module.users' => [
                    'sub.users.manage' => [
                        'label' => 'Users & Impersonate',
                        'description' => 'View staff directory, toggle user status & impersonate accounts.',
                        'actions' => ['view', 'create', 'edit'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $catalog = self::catalog();
        $keys = [];

        foreach (array_keys($catalog['modules']) as $moduleKey) {
            $keys[] = $moduleKey;
            foreach (array_keys(self::MODULE_ACTIONS) as $action) {
                if ($action === 'view') {
                    continue;
                }
                $keys[] = "{$moduleKey}.{$action}";
            }
        }

        foreach (self::SPECIAL_BUTTON_KEYS as $specialKey) {
            $keys[] = $specialKey;
        }

        foreach ($catalog['submodules'] as $subItems) {
            foreach ($subItems as $subKey => $meta) {
                $keys[] = $subKey;
                foreach ($meta['actions'] as $action) {
                    if ($action === 'view') {
                        continue;
                    }
                    $keys[] = "{$subKey}.{$action}";
                }
            }
        }

        return $keys;
    }

    public static function permissionKeyForModuleAction(string $moduleKey, string $action): string
    {
        return $action === 'view' ? $moduleKey : "{$moduleKey}.{$action}";
    }

    public static function permissionKeyForSubmoduleAction(string $subKey, string $action): string
    {
        return $action === 'view' ? $subKey : "{$subKey}.{$action}";
    }

    public static function parentModuleForSubmodule(string $subKey): ?string
    {
        $catalog = self::catalog();
        foreach ($catalog['submodules'] as $moduleKey => $subItems) {
            if (isset($subItems[$subKey])) {
                return $moduleKey;
            }
        }

        return null;
    }

    public static function labelForKey(string $permissionKey): string
    {
        $catalog = self::catalog();

        if (isset($catalog['modules'][$permissionKey])) {
            return $catalog['modules'][$permissionKey]['label'].' — View';
        }

        if (isset($catalog['buttons'][$permissionKey])) {
            return $catalog['buttons'][$permissionKey]['label'];
        }

        if (preg_match('/^(module\.[a-z_]+)\.(create|edit|delete|approve|export)$/', $permissionKey, $m) === 1) {
            $moduleLabel = $catalog['modules'][$m[1]]['label'] ?? $m[1];
            $actionLabel = self::MODULE_ACTIONS[$m[2]] ?? ucfirst($m[2]);

            return "{$moduleLabel} — {$actionLabel}";
        }

        if (preg_match('/^(sub\.[a-z_]+\.[a-z_]+)(?:\.(create|edit|delete|approve|export))?$/', $permissionKey, $m) === 1) {
            $subKey = $m[1];
            $action = $m[2] ?? 'view';
            $actionLabel = self::MODULE_ACTIONS[$action] ?? ucfirst($action);
            foreach ($catalog['submodules'] as $moduleKey => $subItems) {
                if (isset($subItems[$subKey])) {
                    $moduleLabel = $catalog['modules'][$moduleKey]['label'] ?? $moduleKey;
                    $subLabel = $subItems[$subKey]['label'];

                    return "{$moduleLabel} → {$subLabel} — {$actionLabel}";
                }
            }
        }

        return $permissionKey;
    }

    public static function defaultForRole(UserRole $role, string $permissionKey): bool
    {
        if (preg_match('/^(sub\.[a-z_]+\.[a-z_]+)(?:\.(create|edit|delete|approve|export))?$/', $permissionKey, $m) === 1) {
            $parentModule = self::parentModuleForSubmodule($m[1]);
            if ($parentModule !== null) {
                $parentKey = isset($m[2]) ? "{$parentModule}.{$m[2]}" : $parentModule;

                return self::defaultForRole($role, $parentKey);
            }
        }

        if (preg_match('/^(module\.[a-z_]+)\.(create|edit|delete|approve|export)$/', $permissionKey, $m) === 1) {
            return self::defaultForRole($role, $m[1]) && self::defaultForRole($role, 'btn.'.$m[2]);
        }

        if ($role === UserRole::SuperAdmin) {
            return true;
        }

        if ($role === UserRole::SalesAdmin) {
            return in_array($permissionKey, [
                'module.leads',
                'module.associates',
                'module.customers',
                'module.bookings',
                'module.plots',
                'module.engagement',
                'btn.create',
                'btn.edit',
                'btn.delete',
                'btn.approve',
                'btn.export',
            ], true);
        }

        if ($role === UserRole::ProjectManager) {
            return in_array($permissionKey, [
                'module.plots',
                'btn.create',
                'btn.edit',
                'btn.export',
            ], true);
        }

        if ($role === UserRole::FinanceAdmin) {
            return in_array($permissionKey, [
                'module.associates',
                'module.advance',
                'module.bookings',
                'module.accounts',
                'btn.create',
                'btn.edit',
                'btn.delete',
                'btn.approve',
                'btn.export',
                'btn.reverse',
            ], true);
        }

        if ($role === UserRole::Auditor) {
            return in_array($permissionKey, [
                'module.leads',
                'module.associates',
                'module.advance',
                'module.customers',
                'module.plots',
                'module.bookings',
                'module.accounts',
                'btn.export',
            ], true);
        }

        // Associate & Customer portals
        return in_array($permissionKey, [
            'btn.create',
            'btn.edit',
            'btn.export',
        ], true);
    }

    public static function canAccess(User $user, string $permissionKey): bool
    {
        if ($user->role === null) {
            return false;
        }

        $overrides = self::userOverrides($user->id);
        if (array_key_exists($permissionKey, $overrides)) {
            return $overrides[$permissionKey];
        }

        if (preg_match('/^(sub\.[a-z_]+\.[a-z_]+)(?:\.(create|edit|delete|approve|export))?$/', $permissionKey, $m) === 1) {
            $parentModule = self::parentModuleForSubmodule($m[1]);
            if ($parentModule !== null) {
                $parentKey = isset($m[2]) ? "{$parentModule}.{$m[2]}" : $parentModule;
                if (array_key_exists($parentKey, $overrides)) {
                    return $overrides[$parentKey];
                }
            }
        }

        $roleMap = self::rolePermissions($user->role);
        if (array_key_exists($permissionKey, $roleMap)) {
            return $roleMap[$permissionKey];
        }

        // If a granular submenu key isn't explicitly stored yet, inherit from its parent module's live permission.
        if (preg_match('/^(sub\.[a-z_]+\.[a-z_]+)(?:\.(create|edit|delete|approve|export))?$/', $permissionKey, $m) === 1) {
            $parentModule = self::parentModuleForSubmodule($m[1]);
            if ($parentModule !== null) {
                $parentKey = isset($m[2]) ? "{$parentModule}.{$m[2]}" : $parentModule;

                return self::canAccess($user, $parentKey);
            }
        }

        // When a role has customized module permissions, global btn.<action> reflects whether any module grants that action.
        if (
            $roleMap !== []
            && in_array($permissionKey, ['btn.create', 'btn.edit', 'btn.delete', 'btn.approve', 'btn.export'], true)
        ) {
            $action = substr($permissionKey, 4);
            foreach ($roleMap as $k => $allowed) {
                if ($allowed && str_ends_with($k, ".{$action}")) {
                    return true;
                }
            }

            return false;
        }

        return self::defaultForRole($user->role, $permissionKey);
    }

    /**
     * @return array<string, bool>
     */
    public static function resolvedMatrixForRole(UserRole $role): array
    {
        $stored = self::rolePermissions($role);
        $matrix = [];

        foreach (self::allKeys() as $key) {
            $matrix[$key] = array_key_exists($key, $stored)
                ? $stored[$key]
                : self::defaultForRole($role, $key);
        }

        return $matrix;
    }

    /**
     * @return array<string, bool>
     */
    public static function moduleAccessFor(User $user): array
    {
        $leads = self::canAccessModuleOrAnySub($user, 'module.leads');
        $associates = self::canAccessModuleOrAnySub($user, 'module.associates');
        $advance = self::canAccessModuleOrAnySub($user, 'module.advance');
        $customers = self::canAccessModuleOrAnySub($user, 'module.customers');
        $plots = self::canAccessModuleOrAnySub($user, 'module.plots');
        $bookings = self::canAccessModuleOrAnySub($user, 'module.bookings');
        $accounts = self::canAccessModuleOrAnySub($user, 'module.accounts');
        $engagement = self::canAccessModuleOrAnySub($user, 'module.engagement');
        $cms = self::canAccessModuleOrAnySub($user, 'module.cms');
        $users = self::canAccessModuleOrAnySub($user, 'module.users');
        $settings = self::canAccessModuleOrAnySub($user, 'module.settings');

        return [
            'leads' => $leads,
            'associates' => $associates,
            'advance' => $advance,
            'customers' => $customers,
            'plots' => $plots,
            'bookings' => $bookings,
            'accounts' => $accounts,
            'engagement' => $engagement,
            'cms' => $cms,
            'users' => $users,
            'settings' => $settings,
            // Legacy aggregate keys for existing views/tests
            'projects' => $plots,
            'sales' => $leads || $customers || $bookings,
            'finance' => $accounts,
            'audit' => $accounts || $settings,
        ];
    }

    /**
     * Infer the module key (e.g. 'module.plots') from the current request's route middleware or path.
     */
    public static function resolveModuleFromRequest(Request $request): ?string
    {
        $middlewares = $request->route()?->gatherMiddleware() ?? [];

        foreach ($middlewares as $middleware) {
            if (! is_string($middleware) || ! str_starts_with($middleware, 'permission:')) {
                continue;
            }

            $list = explode(',', substr($middleware, strlen('permission:')));
            foreach ($list as $item) {
                $item = trim($item);
                if (preg_match('/^module\.[a-z_]+$/', $item) === 1) {
                    return $item;
                }
            }
        }

        $path = trim($request->path(), '/');

        return match (true) {
            str_starts_with($path, 'admin/settings'), str_starts_with($path, 'admin/roles-permissions') => 'module.settings',
            str_starts_with($path, 'admin/leads') => 'module.leads',
            str_starts_with($path, 'admin/associates'), str_starts_with($path, 'admin/genealogy'), str_starts_with($path, 'admin/rank-slabs') => 'module.associates',
            str_starts_with($path, 'admin/advances') => 'module.advance',
            str_starts_with($path, 'admin/customers') => 'module.customers',
            str_starts_with($path, 'admin/projects'), str_starts_with($path, 'admin/plots'), str_starts_with($path, 'admin/plot-management'), str_starts_with($path, 'admin/plc-charges') => 'module.plots',
            str_starts_with($path, 'admin/bookings') => 'module.bookings',
            str_starts_with($path, 'admin/accounts'), str_starts_with($path, 'admin/commissions'), str_starts_with($path, 'admin/payouts'), str_starts_with($path, 'admin/expenses'), str_starts_with($path, 'admin/tds'), str_starts_with($path, 'admin/reports') => 'module.accounts',
            str_starts_with($path, 'admin/rewards'), str_starts_with($path, 'admin/announcements'), str_starts_with($path, 'admin/support') => 'module.engagement',
            str_starts_with($path, 'admin/cms') => 'module.cms',
            str_starts_with($path, 'admin/users') => 'module.users',
            default => null,
        };
    }

    public static function resolveSubmoduleFromRequest(Request $request): ?string
    {
        $routeName = (string) ($request->route()?->getName() ?? '');

        return match (true) {
            $routeName === 'admin.roles-permissions.index' || str_starts_with($routeName, 'admin.roles-permissions.') => 'sub.settings.roles',
            str_starts_with($routeName, 'admin.settings.') && $request->string('tab')->toString() === 'slabs' => 'sub.settings.slabs',
            str_starts_with($routeName, 'admin.settings.') && $request->string('tab')->toString() === 'logs' => 'sub.settings.logs',
            str_starts_with($routeName, 'admin.settings.') => 'sub.settings.policy',

            str_starts_with($routeName, 'admin.leads.categories') => 'sub.leads.category',
            str_starts_with($routeName, 'admin.leads.sources') => 'sub.leads.source',
            $routeName === 'admin.leads.create' => 'sub.leads.create',
            str_starts_with($routeName, 'admin.leads.followup') => 'sub.leads.followup',
            str_starts_with($routeName, 'admin.leads.') => 'sub.leads.report',

            $routeName === 'admin.associates.create' => 'sub.associates.add',
            $routeName === 'admin.associates.kyc-report' || str_starts_with($routeName, 'admin.associates.kyc') => 'sub.associates.kyc',
            $routeName === 'admin.associates.direct-downline' => 'sub.associates.direct_downline',
            $routeName === 'admin.associates.downline-report' => 'sub.associates.downline',
            str_starts_with($routeName, 'admin.genealogy.') => 'sub.associates.treeview',
            $routeName === 'admin.associates.login-report' => 'sub.associates.login_report',
            $routeName === 'admin.associates.business-report' => 'sub.associates.business_report',
            str_starts_with($routeName, 'admin.associates.edit-rank') => 'sub.associates.edit_rank',
            str_starts_with($routeName, 'admin.associates.') => 'sub.associates.report',

            str_starts_with($routeName, 'admin.advances.repayment') => 'sub.advance.repayment',
            str_starts_with($routeName, 'admin.advances.ledger') => 'sub.advance.ledger',
            str_starts_with($routeName, 'admin.advances.') => 'sub.advance.payment',

            $routeName === 'admin.customers.create' => 'sub.customers.add',
            $routeName === 'admin.customers.login-report' => 'sub.customers.login_report',
            str_starts_with($routeName, 'admin.customers.') => 'sub.customers.report',

            str_starts_with($routeName, 'admin.plot-management.plc') => 'sub.plots.plc',
            str_starts_with($routeName, 'admin.plot-management.projects') => 'sub.plots.projects',
            str_starts_with($routeName, 'admin.plot-management.blocks') => 'sub.plots.blocks',
            str_starts_with($routeName, 'admin.plot-management.plots.create') || $routeName === 'admin.plot-management.plots.store' => 'sub.plots.add_plot',
            str_starts_with($routeName, 'admin.plot-management.hold-report') => 'sub.plots.hold_report',
            str_starts_with($routeName, 'admin.plot-management.hold') => 'sub.plots.hold',
            $routeName === 'admin.plot-management.layout' => 'sub.plots.layout',
            $routeName === 'admin.plot-management.availability' => 'sub.plots.availability',
            str_starts_with($routeName, 'admin.plot-management.') || str_starts_with($routeName, 'admin.projects.') || str_starts_with($routeName, 'admin.plots.') => 'sub.plots.report',

            str_starts_with($routeName, 'admin.bookings.new') => 'sub.bookings.new',
            $routeName === 'admin.bookings.report' => 'sub.bookings.report',
            str_starts_with($routeName, 'admin.bookings.reverse') => 'sub.bookings.reverse',
            $routeName === 'admin.bookings.ledger' || str_starts_with($routeName, 'admin.bookings.edit') => 'sub.bookings.ledger',
            str_starts_with($routeName, 'admin.bookings.receipt') => 'sub.bookings.receipt',
            str_starts_with($routeName, 'admin.bookings.') => 'sub.bookings.registry',

            str_starts_with($routeName, 'admin.accounts.closing') => 'sub.accounts.closing',
            str_starts_with($routeName, 'admin.accounts.reverse-closing') => 'sub.accounts.reverse_closing',
            str_starts_with($routeName, 'admin.accounts.expense-heads') => 'sub.accounts.expense_heads',
            $routeName === 'admin.accounts.expenses.create' || $routeName === 'admin.accounts.expenses.store' => 'sub.accounts.expenses',
            str_starts_with($routeName, 'admin.accounts.expenses') => 'sub.accounts.expense_report',
            $routeName === 'admin.accounts.direct-income' => 'sub.accounts.direct_income',
            $routeName === 'admin.accounts.level-income' => 'sub.accounts.level_income',
            $routeName === 'admin.accounts.transaction-report' => 'sub.accounts.transaction_report',
            $routeName === 'admin.accounts.business-report' => 'sub.accounts.business_report',
            str_starts_with($routeName, 'admin.commissions.') => 'sub.accounts.commissions',
            str_starts_with($routeName, 'admin.bv.') => 'sub.accounts.bv',
            str_starts_with($routeName, 'admin.payouts.') => 'sub.accounts.payout_batches',
            str_starts_with($routeName, 'admin.reversals.') => 'sub.accounts.reversals',
            str_starts_with($routeName, 'admin.reports.') => 'sub.accounts.reports',

            str_starts_with($routeName, 'admin.rewards.') => 'sub.engagement.rewards',
            str_starts_with($routeName, 'admin.announcements.') => 'sub.engagement.announcements',
            str_starts_with($routeName, 'admin.support.') => 'sub.engagement.support',
            str_starts_with($routeName, 'admin.landing-cms.') => 'sub.cms.manage',
            str_starts_with($routeName, 'admin.users.') => 'sub.users.manage',

            default => null,
        };
    }

    /**
     * Evaluate a permission key with optional module / submodule context so btn.create/edit/delete/approve/export
     * resolve independently per module or submenu.
     */
    public static function canAccessForModule(User $user, string $permissionKey, ?string $moduleKey = null, ?string $submoduleKey = null): bool
    {
        if (
            $moduleKey !== null
            && in_array($permissionKey, ['btn.create', 'btn.edit', 'btn.delete', 'btn.approve', 'btn.export'], true)
        ) {
            $action = substr($permissionKey, 4);

            if ($submoduleKey !== null) {
                $subActions = self::catalog()['submodules'][$moduleKey][$submoduleKey]['actions'] ?? [];
                if (in_array($action, $subActions, true)) {
                    return self::canAccess($user, "{$submoduleKey}.{$action}");
                }
            }

            return self::canAccess($user, "{$moduleKey}.{$action}");
        }

        return self::canAccess($user, $permissionKey);
    }

    /**
     * @return array<int, string>
     */
    public static function disabledButtonPermissions(User $user, ?string $moduleKey = null): array
    {
        $disabled = [];

        foreach (['btn.create', 'btn.edit', 'btn.delete', 'btn.approve', 'btn.export'] as $btnKey) {
            if (! self::canAccessForModule($user, $btnKey, $moduleKey)) {
                $disabled[] = $btnKey;
            }
        }

        foreach (self::SPECIAL_BUTTON_KEYS as $specialKey) {
            if (! self::canAccess($user, $specialKey)) {
                $disabled[] = $specialKey;
            }
        }

        return $disabled;
    }

    public static function clearCache(): void
    {
        self::$roleCache = [];
        self::$userOverrideCache = [];
        self::$tablesReady = null;
    }

    private static function canAccessModuleOrAnySub(User $user, string $moduleKey): bool
    {
        if (self::canAccess($user, $moduleKey)) {
            return true;
        }

        $submodules = self::catalog()['submodules'][$moduleKey] ?? [];
        foreach (array_keys($submodules) as $subKey) {
            if (self::canAccess($user, $subKey)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, bool>
     */
    private static function rolePermissions(UserRole $role): array
    {
        if (! self::tablesExist()) {
            return [];
        }

        $roleValue = $role->value;
        if (! isset(self::$roleCache[$roleValue])) {
            self::$roleCache[$roleValue] = RolePermission::query()
                ->where('role', $roleValue)
                ->pluck('allowed', 'permission_key')
                ->map(static fn (mixed $v): bool => (bool) $v)
                ->all();
        }

        return self::$roleCache[$roleValue];
    }

    /**
     * @return array<string, bool>
     */
    private static function userOverrides(int $userId): array
    {
        if (! self::tablesExist()) {
            return [];
        }

        if (! isset(self::$userOverrideCache[$userId])) {
            self::$userOverrideCache[$userId] = UserPermissionOverride::query()
                ->where('user_id', $userId)
                ->pluck('allowed', 'permission_key')
                ->map(static fn (mixed $v): bool => (bool) $v)
                ->all();
        }

        return self::$userOverrideCache[$userId];
    }

    private static function tablesExist(): bool
    {
        if (self::$tablesReady === null) {
            try {
                self::$tablesReady = Schema::hasTable('role_permissions')
                    && Schema::hasTable('user_permission_overrides');
            } catch (\Throwable) {
                self::$tablesReady = false;
            }
        }

        return self::$tablesReady;
    }
}
