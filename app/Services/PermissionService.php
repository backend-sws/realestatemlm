<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Models\RolePermission;
use App\Models\User;
use App\Models\UserPermissionOverride;
use Illuminate\Support\Facades\Schema;

class PermissionService
{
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
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function allKeys(): array
    {
        $catalog = self::catalog();

        return array_values(array_merge(
            array_keys($catalog['modules']),
            array_keys($catalog['buttons']),
        ));
    }

    public static function defaultForRole(UserRole $role, string $permissionKey): bool
    {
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

        $roleMap = self::rolePermissions($user->role);
        if (array_key_exists($permissionKey, $roleMap)) {
            return $roleMap[$permissionKey];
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
        $leads = self::canAccess($user, 'module.leads');
        $associates = self::canAccess($user, 'module.associates');
        $advance = self::canAccess($user, 'module.advance');
        $customers = self::canAccess($user, 'module.customers');
        $plots = self::canAccess($user, 'module.plots');
        $bookings = self::canAccess($user, 'module.bookings');
        $accounts = self::canAccess($user, 'module.accounts');
        $engagement = self::canAccess($user, 'module.engagement');
        $cms = self::canAccess($user, 'module.cms');
        $users = self::canAccess($user, 'module.users');
        $settings = self::canAccess($user, 'module.settings');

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
     * @return array<int, string>
     */
    public static function disabledButtonPermissions(User $user): array
    {
        $disabled = [];

        foreach (array_keys(self::catalog()['buttons']) as $btnKey) {
            if (! self::canAccess($user, $btnKey)) {
                $disabled[] = $btnKey;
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
