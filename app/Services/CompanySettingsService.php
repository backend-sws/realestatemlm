<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Models\User;
use App\Support\ServiceResult;

class CompanySettingsService extends BaseService
{
    /**
     * Update owner policy settings with strict V1 18% commission cap guardrail and audit trail.
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePolicySettings(User $actor, array $data, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.settings.edit')) {
            throw new UnauthorizedActionException('You do not have permission to modify company policy settings.');
        }

        return $this->runInTransaction(function () use ($actor, $data, $reason): ServiceResult {
            $settings = CompanySettings::query()->latest('policy_version')->lockForUpdate()->firstOrFail();
            $before = $settings->toArray();

            $maxCap = (float) ($data['max_commission_cap'] ?? $settings->max_commission_cap);
            if ($maxCap > 18.00) {
                throw new BusinessRuleException(
                    'Rates above 18% cannot be activated in V1 without a separate signed policy migration.',
                    'COMMISSION_CAP_EXCEEDED',
                );
            }

            $enableLivePayout = (bool) ($data['live_payout_enabled'] ?? false);
            $qualificationPeriod = $data['qualification_period'] ?? $settings->qualification_period?->value;
            $selfTargetMode = $data['self_target_mode'] ?? $settings->self_target_mode?->value;

            if ($enableLivePayout && ($qualificationPeriod === null || $selfTargetMode === null)) {
                throw new BusinessRuleException(
                    'Select Qualification Period and Self Business Target Mode before enabling live payouts.',
                    'NEEDS_CONFIGURATION',
                );
            }

            $settings->update([
                'company_name' => $data['company_name'],
                'support_email' => array_key_exists('support_email', $data) ? $data['support_email'] : $settings->support_email,
                'max_commission_cap' => $maxCap,
                'qualification_period' => $qualificationPeriod,
                'self_target_mode' => $selfTargetMode,
                'entry_rank_enabled' => (bool) ($data['entry_rank_enabled'] ?? false),
                'payout_cycle' => $data['payout_cycle'] ?? $settings->payout_cycle,
                'min_payout_threshold' => $data['min_payout_threshold'] ?? $settings->min_payout_threshold,
                'live_payout_enabled' => $enableLivePayout,
                'show_legacy_business_fields' => (bool) ($data['show_legacy_business_fields'] ?? false),
                'approved_by' => $enableLivePayout ? $actor->id : $settings->approved_by,
                'approved_at' => $enableLivePayout ? now() : $settings->approved_at,
            ]);

            $this->recordAudit(
                action: 'COMPANY_SETTINGS_UPDATED',
                entityType: CompanySettings::class,
                entityId: $settings->id,
                before: $before,
                after: $settings->fresh()->toArray(),
                reason: $reason,
            );

            return $this->ok('Company policy settings saved and audited.', $settings);
        });
    }

    /**
     * Update a rank slab safely, keeping overlap-free boundaries and 18% V1 cap.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateRankSlab(User $actor, RankSlab $slab, array $data, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.settings.edit')) {
            throw new UnauthorizedActionException('You do not have permission to modify rank slabs.');
        }

        return $this->runInTransaction(function () use ($slab, $data, $reason): ServiceResult {
            $rate = (float) $data['commission_rate'];
            if ($rate > 18.00) {
                throw new BusinessRuleException('V1 commission rate cannot exceed 18%.', 'COMMISSION_CAP_EXCEEDED');
            }

            if ((float) $data['group_business_min'] >= (float) $data['group_business_max']) {
                throw new BusinessRuleException('Group business minimum must be strictly less than maximum.', 'INVALID_SLAB_RANGE');
            }

            $before = $slab->toArray();

            $slab->update([
                'name' => $data['name'],
                'group_business_min' => $data['group_business_min'],
                'group_business_max' => $data['group_business_max'],
                'commission_rate' => $rate,
                'self_business_target' => $data['self_business_target'],
                'reward_name' => $data['reward_name'] ?? null,
                'reward_value' => $data['reward_value'] ?? 0,
                'is_draft' => (bool) ($data['is_draft'] ?? true),
                'enabled' => (bool) ($data['enabled'] ?? false),
            ]);

            $this->recordAudit(
                action: 'RANK_SLAB_UPDATED',
                entityType: RankSlab::class,
                entityId: $slab->id,
                before: $before,
                after: $slab->fresh()->toArray(),
                reason: $reason,
            );

            return $this->ok("Rank {$slab->rank_level} ({$slab->name}) updated.", $slab);
        });
    }

    /**
     * Clone current slabs into a new policy_version so historical calculations stay isolated (A17).
     */
    public function publishNewPolicyVersion(User $actor, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.settings.edit')) {
            throw new UnauthorizedActionException('You do not have permission to publish a new policy version.');
        }

        return $this->runInTransaction(function () use ($actor, $reason): ServiceResult {
            $settings = CompanySettings::query()->latest('policy_version')->lockForUpdate()->firstOrFail();
            $oldVersion = $settings->policy_version;
            $newVersion = $oldVersion + 1;

            $existingSlabs = RankSlab::query()
                ->where('policy_version', $oldVersion)
                ->orderBy('rank_level')
                ->get();

            foreach ($existingSlabs as $slab) {
                RankSlab::query()->create([
                    'policy_version' => $newVersion,
                    'rank_level' => $slab->rank_level,
                    'rank_code' => $slab->rank_code,
                    'name' => $slab->name,
                    'group_business_min' => $slab->group_business_min,
                    'group_business_max' => $slab->group_business_max,
                    'commission_rate' => $slab->commission_rate,
                    'self_business_target' => $slab->self_business_target,
                    'reward_name' => $slab->reward_name,
                    'reward_value' => $slab->reward_value,
                    'is_draft' => false,
                    'enabled' => true,
                    'effective_from' => now()->toDateString(),
                ]);
            }

            $settings->update([
                'policy_version' => $newVersion,
                'approved_by' => $actor->id,
                'approved_at' => now(),
            ]);

            $this->recordAudit(
                action: 'POLICY_VERSION_PUBLISHED',
                entityType: CompanySettings::class,
                entityId: $settings->id,
                before: ['policy_version' => $oldVersion],
                after: ['policy_version' => $newVersion],
                reason: $reason,
            );

            return $this->ok("Published Policy Version v{$newVersion}. Historical sales remain locked on v{$oldVersion}.", $settings, 201);
        });
    }
}
