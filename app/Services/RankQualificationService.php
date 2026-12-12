<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\SelfTargetMode;
use App\Models\Associate;
use App\Models\CompanySettings;
use App\Models\RankSlab;

class RankQualificationService extends BaseService
{
    public function __construct(
        private readonly BusinessVolumeService $volumeService,
    ) {}

    /**
     * Evaluate an associate's qualified commission rank & rate under the active policy version.
     * Enforces overlap-free [min, max) group business brackets, self target gate, and 18% V1 cap.
     *
     * @return array{rank_level: int, rank_code: string, name: string, rate: float, self_business: float, group_business: float, qualified: bool, using_draft_slabs: bool, reason: string}
     */
    public function evaluateAssociate(
        Associate $associate,
        ?CompanySettings $settings = null,
        bool $allowDraftFallback = true,
        float $additionalSelfVolume = 0.0,
        float $additionalGroupVolume = 0.0,
    ): array {
        $resolvedSettings = $settings ?? CompanySettings::query()->latest('policy_version')->firstOrFail();
        $totals = $this->volumeService->totalsForAssociate($associate, $resolvedSettings->qualification_period);

        $selfBusiness = round($totals['self_business'] + $additionalSelfVolume, 2);
        $groupBusiness = round($totals['group_business'] + $additionalGroupVolume, 2);

        $cap = min((float) $resolvedSettings->max_commission_cap, 18.00);

        if (! $associate->isActive()) {
            return [
                'rank_level' => 0,
                'rank_code' => 'INACTIVE',
                'name' => 'Inactive Account',
                'rate' => 0.0,
                'self_business' => $selfBusiness,
                'group_business' => $groupBusiness,
                'qualified' => false,
                'using_draft_slabs' => false,
                'reason' => 'Associate account is not active.',
            ];
        }

        if ($associate->isLeadershipAccount()) {
            return [
                'rank_level' => 0,
                'rank_code' => (string) $associate->leadership_type,
                'name' => $associate->leadershipLabel() ?? 'Leadership Account (1% Fixed)',
                'rate' => 1.0,
                'self_business' => $selfBusiness,
                'group_business' => $groupBusiness,
                'qualified' => true,
                'using_draft_slabs' => false,
                'reason' => 'Fixed 1% leadership account (not subject to Rank Slab).',
            ];
        }

        $slabs = RankSlab::query()
            ->where('policy_version', $resolvedSettings->policy_version)
            ->where('enabled', true)
            ->orderByDesc('rank_level')
            ->get();

        $usingDraft = false;
        if ($slabs->isEmpty() && $allowDraftFallback) {
            $usingDraft = true;
            $slabs = RankSlab::query()
                ->where('policy_version', $resolvedSettings->policy_version)
                ->orderByDesc('rank_level')
                ->get();
        }

        if ($slabs->isEmpty()) {
            return [
                'rank_level' => 0,
                'rank_code' => 'UNCONFIGURED',
                'name' => 'No Enabled Rank Slabs',
                'rate' => 0.0,
                'self_business' => $selfBusiness,
                'group_business' => $groupBusiness,
                'qualified' => false,
                'using_draft_slabs' => false,
                'reason' => 'No rank slabs enabled for policy version '.$resolvedSettings->policy_version.'.',
            ];
        }

        $enforceSelfGate = in_array(
            $resolvedSettings->self_target_mode,
            [SelfTargetMode::RankUpgradeGate, SelfTargetMode::Both],
            true,
        );

        $assignedSlab = $associate->rank_slab_id
            ? ($slabs->firstWhere('id', $associate->rank_slab_id) ?? RankSlab::query()->find($associate->rank_slab_id))
            : null;

        $volumeSlab = null;
        foreach ($slabs as $slab) {
            $min = (float) $slab->group_business_min;
            $max = (float) $slab->group_business_max;
            $inRange = $groupBusiness >= $min && $groupBusiness < $max;

            if (! $inRange && $groupBusiness < $min) {
                continue;
            }

            if ($slab->rank_level === 1 && ! $resolvedSettings->entry_rank_enabled && ! $allowDraftFallback) {
                continue;
            }

            $selfRequired = (float) $slab->self_business_target;
            if ($enforceSelfGate && $slab->rank_level > 1 && $selfBusiness < $selfRequired) {
                continue;
            }

            $volumeSlab = $slab;
            break;
        }

        $effectiveSlab = $volumeSlab;
        if ($assignedSlab !== null && ($volumeSlab === null || (int) $assignedSlab->rank_level > (int) $volumeSlab->rank_level)) {
            $effectiveSlab = $assignedSlab;
        }

        if ($effectiveSlab !== null) {
            $rate = min((float) $effectiveSlab->commission_rate, $cap);
            $isAssignedOverride = $assignedSlab !== null && $effectiveSlab->id === $assignedSlab->id
                && ($volumeSlab === null || (int) $assignedSlab->rank_level > (int) $volumeSlab->rank_level);

            return [
                'rank_level' => (int) $effectiveSlab->rank_level,
                'rank_code' => $effectiveSlab->rank_code,
                'name' => $effectiveSlab->name,
                'rate' => round($rate, 2),
                'self_business' => $selfBusiness,
                'group_business' => $groupBusiness,
                'qualified' => true,
                'using_draft_slabs' => $usingDraft,
                'reason' => $isAssignedOverride
                    ? 'Assigned rank slab ('.$effectiveSlab->name.')'
                    : ($usingDraft ? 'Evaluated via draft slab preview' : 'Qualified under Policy v'.$resolvedSettings->policy_version),
            ];
        }

        return [
            'rank_level' => 0,
            'rank_code' => 'UNQUALIFIED',
            'name' => 'Not Qualified',
            'rate' => 0.0,
            'self_business' => $selfBusiness,
            'group_business' => $groupBusiness,
            'qualified' => false,
            'using_draft_slabs' => $usingDraft,
            'reason' => 'Did not meet rank slab criteria or entry 5% approval.',
        ];
    }
}
