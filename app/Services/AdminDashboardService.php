<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardService extends BaseService
{
    /**
     * Compile overview metrics, role module summaries, owner configuration status, and recent audit activity.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $viewer): array
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();

        $totalAssociates = Associate::query()->count();
        $activeAssociates = Associate::query()->where('status', 'ACTIVE')->count();
        $pendingKyc = Associate::query()->where('kyc_status', KycStatus::Pending->value)->count();
        $verifiedKyc = Associate::query()->where('kyc_status', KycStatus::Verified->value)->count();

        $projectsCount = Schema::hasTable('projects') ? (int) DB::table('projects')->count() : 0;
        $plotsCount = Schema::hasTable('plots') ? (int) DB::table('plots')->count() : 0;
        $availablePlotsCount = Schema::hasTable('plots') ? (int) DB::table('plots')->where('status', 'AVAILABLE')->count() : 0;
        $leadsCount = Schema::hasTable('leads') ? (int) DB::table('leads')->count() : 0;
        $bookingsCount = Schema::hasTable('bookings') ? (int) DB::table('bookings')->count() : 0;
        $eligibleBookingsCount = Schema::hasTable('bookings') ? (int) DB::table('bookings')->whereNotNull('eligible_at')->whereNull('cancelled_at')->count() : 0;

        $rankSlabs = RankSlab::query()
            ->where('policy_version', $settings?->policy_version ?? 1)
            ->orderBy('rank_level')
            ->get();

        $recentAssociates = Associate::query()
            ->with(['user', 'sponsor.user'])
            ->latest()
            ->limit(6)
            ->get();

        $recentAudits = AuditLog::query()
            ->with('actor')
            ->latest()
            ->limit(8)
            ->get();

        $ownerChecklist = [
            [
                'label' => 'Qualification Period',
                'value' => $settings?->qualification_period?->label() ?? 'NEEDS_APPROVAL',
                'ready' => $settings?->qualification_period !== null,
            ],
            [
                'label' => 'Self Business Target Mode',
                'value' => $settings?->self_target_mode?->label() ?? 'NEEDS_APPROVAL',
                'ready' => $settings?->self_target_mode !== null,
            ],
            [
                'label' => 'Entry 5% Rule Approval',
                'value' => ($settings?->entry_rank_enabled ?? false) ? 'Enabled' : 'Disabled (Pending Approval)',
                'ready' => (bool) ($settings?->entry_rank_enabled ?? false),
            ],
            [
                'label' => 'Rank Slabs (5%–18% Cap)',
                'value' => $rankSlabs->where('is_draft', false)->isNotEmpty() ? 'Approved' : 'DRAFT (RSC Reference)',
                'ready' => $rankSlabs->where('is_draft', false)->isNotEmpty(),
            ],
            [
                'label' => 'Live Payout Switch',
                'value' => ($settings?->live_payout_enabled ?? false) ? 'Enabled' : 'Disabled (NEEDS_CONFIGURATION)',
                'ready' => (bool) ($settings?->live_payout_enabled ?? false),
            ],
        ];

        $moduleAccess = [
            'projects' => $viewer->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager, UserRole::Auditor),
            'sales' => $viewer->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::Auditor),
            'finance' => $viewer->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin, UserRole::Auditor),
            'associates' => $viewer->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin, UserRole::Auditor),
            'settings' => $viewer->hasRole(UserRole::SuperAdmin),
            'audit' => $viewer->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin, UserRole::Auditor),
        ];

        return [
            'viewer' => $viewer,
            'settings' => $settings,
            'configurationStatus' => $settings?->configurationStatus() ?? 'NEEDS_CONFIGURATION',
            'stats' => [
                'total_projects' => $projectsCount,
                'total_plots' => $plotsCount,
                'available_plots' => $availablePlotsCount,
                'total_associates' => $totalAssociates,
                'active_associates' => $activeAssociates,
                'pending_kyc' => $pendingKyc,
                'verified_kyc' => $verifiedKyc,
                'total_leads' => $leadsCount,
                'total_bookings' => $bookingsCount,
                'eligible_bookings' => $eligibleBookingsCount,
                'staff_users' => User::query()->where('role', '!=', UserRole::Associate->value)->count(),
            ],
            'rankSlabs' => $rankSlabs,
            'recentAssociates' => $recentAssociates,
            'recentAudits' => $recentAudits,
            'ownerChecklist' => $ownerChecklist,
            'moduleAccess' => $moduleAccess,
        ];
    }
}
