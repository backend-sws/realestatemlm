<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\RewardClaimStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\RankSlab;
use App\Models\RewardClaim;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\HasStatusTransitions;
use Illuminate\Support\Collection;

class RewardService extends BaseService
{
    use HasStatusTransitions;

    public function __construct(
        private readonly BusinessVolumeService $volumeService,
    ) {}

    /**
     * Build associate's milestone reward catalog with live eligibility & existing claim states.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listCatalogForAssociate(Associate $associate, ?CompanySettings $settings = null): Collection
    {
        $resolvedSettings = $settings ?? CompanySettings::query()->latest('policy_version')->first();
        if ($resolvedSettings === null) {
            return collect();
        }

        $totals = $this->volumeService->totalsForAssociate($associate, $resolvedSettings->qualification_period);
        $rewardSelfBusiness = round($totals['self_business'] + (float) ($associate->legacy_self_business ?? 0), 2);
        $rewardGroupBusiness = round($totals['group_business'] + (float) ($associate->legacy_group_business ?? 0), 2);
        $minRewardRankLevel = (int) ($associate->reward_starting_rank_level ?? 0);

        $hasVerifiedSale = ((float) ($associate->legacy_self_business ?? 0) > 0.0)
            || Booking::query()
                ->where('seller_associate_id', $associate->id)
                ->whereNull('cancelled_at')
                ->whereNotNull('sale_verified_at')
                ->exists();

        $existingClaims = RewardClaim::query()
            ->where('associate_id', $associate->id)
            ->get()
            ->keyBy('rank_slab_id');

        $slabs = RankSlab::query()
            ->where('policy_version', $resolvedSettings->policy_version)
            ->whereNotNull('reward_name')
            ->orderBy('rank_level')
            ->get();

        return $slabs->map(function (RankSlab $slab) use ($associate, $rewardSelfBusiness, $rewardGroupBusiness, $minRewardRankLevel, $hasVerifiedSale, $existingClaims): array {
            $claim = $existingClaims->get($slab->id);
            $belowStartingRank = $minRewardRankLevel > 0 && (int) $slab->rank_level < $minRewardRankLevel;
            $meetsGroup = $rewardGroupBusiness >= (float) $slab->group_business_min;
            $meetsSelf = $rewardSelfBusiness >= (float) $slab->self_business_target;
            $kycVerified = $associate->isActive() && $associate->kyc_status === KycStatus::Verified;
            $canClaim = $claim === null && ! $belowStartingRank && $kycVerified && $hasVerifiedSale && $meetsGroup && $meetsSelf;

            $statusLabel = $claim
                ? $claim->status->label()
                : ($belowStartingRank
                    ? "Starts at Rank {$minRewardRankLevel}"
                    : ($canClaim ? 'Eligible to Claim' : 'Locked'));

            return [
                'slab' => $slab,
                'claim' => $claim,
                'below_starting_rank' => $belowStartingRank,
                'meets_group' => $meetsGroup,
                'meets_self' => $meetsSelf,
                'kyc_verified' => $kycVerified,
                'has_verified_sale' => $hasVerifiedSale,
                'can_claim' => $canClaim,
                'status_label' => $statusLabel,
            ];
        });
    }

    /**
     * Submit an associate reward milestone claim after strict eligibility verification.
     */
    public function submitClaim(User $actor, Associate $associate, RankSlab $slab): ServiceResult
    {
        if ($actor->id !== $associate->user_id && ! $actor->canAccess('module.engagement.create')) {
            throw new UnauthorizedActionException('You cannot submit a reward claim for another associate.');
        }

        return $this->runInTransaction(function () use ($associate, $slab): ServiceResult {
            $lockedAssoc = Associate::query()->lockForUpdate()->findOrFail($associate->id);

            if (! $lockedAssoc->isActive() || $lockedAssoc->kyc_status !== KycStatus::Verified) {
                throw new BusinessRuleException('Active account and verified KYC are required before claiming milestone rewards.', 'KYC_REQUIRED');
            }

            if (RewardClaim::query()->where('associate_id', $lockedAssoc->id)->where('rank_slab_id', $slab->id)->exists()) {
                throw new BusinessRuleException("Reward for {$slab->name} has already been claimed.", 'DUPLICATE_REWARD_CLAIM');
            }

            $minRewardRankLevel = (int) ($lockedAssoc->reward_starting_rank_level ?? 0);
            if ($minRewardRankLevel > 0 && (int) $slab->rank_level < $minRewardRankLevel) {
                throw new BusinessRuleException(
                    "Rewards for this associate start from Rank Level {$minRewardRankLevel}.",
                    'REWARD_BELOW_STARTING_RANK',
                );
            }

            $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
            $totals = $this->volumeService->totalsForAssociate($lockedAssoc, $settings->qualification_period);
            $rewardSelfBusiness = round($totals['self_business'] + (float) ($lockedAssoc->legacy_self_business ?? 0), 2);
            $rewardGroupBusiness = round($totals['group_business'] + (float) ($lockedAssoc->legacy_group_business ?? 0), 2);

            $hasVerifiedSale = ((float) ($lockedAssoc->legacy_self_business ?? 0) > 0.0)
                || Booking::query()
                    ->where('seller_associate_id', $lockedAssoc->id)
                    ->whereNull('cancelled_at')
                    ->whereNotNull('sale_verified_at')
                    ->exists();

            if (! $hasVerifiedSale) {
                throw new BusinessRuleException('At least one verified plot sale is required before claiming rewards.', 'NO_VERIFIED_SALE');
            }

            if ($rewardGroupBusiness < (float) $slab->group_business_min || $rewardSelfBusiness < (float) $slab->self_business_target) {
                throw new BusinessRuleException(
                    "Business volume targets for {$slab->name} ({$slab->reward_name}) are not met yet.",
                    'REWARD_TARGETS_NOT_MET',
                );
            }

            $claim = RewardClaim::query()->create([
                'associate_id' => $lockedAssoc->id,
                'rank_slab_id' => $slab->id,
                'group_business_snapshot' => $rewardGroupBusiness,
                'self_business_snapshot' => $rewardSelfBusiness,
                'status' => RewardClaimStatus::Eligible,
                'remarks' => 'Submitted from Associate Portal',
            ]);

            $this->recordAudit(
                action: 'REWARD_CLAIM_SUBMITTED',
                entityType: RewardClaim::class,
                entityId: $claim->id,
                after: $claim->toArray(),
                reason: "Associate {$lockedAssoc->associate_code} claimed {$slab->reward_name}",
            );

            return $this->ok("Reward claim submitted for {$slab->name} ({$slab->reward_name}).", $claim, 201);
        });
    }

    /**
     * Manual Admin / Finance review and fulfillment progression for reward claims.
     */
    public function decideClaim(
        User $actor,
        RewardClaim $claim,
        RewardClaimStatus $targetStatus,
        ?string $deliveryProof,
        string $reason,
    ): ServiceResult {
        if (! $actor->canAccess('module.engagement.approve')) {
            throw new UnauthorizedActionException('You do not have permission to process reward claims.');
        }

        return $this->runInTransaction(function () use ($actor, $claim, $targetStatus, $deliveryProof, $reason): ServiceResult {
            $locked = RewardClaim::query()->lockForUpdate()->findOrFail($claim->id);

            $allowed = match ($locked->status) {
                RewardClaimStatus::Eligible => [RewardClaimStatus::Approved, RewardClaimStatus::RejectedOnHold],
                RewardClaimStatus::Approved => [RewardClaimStatus::Ordered, RewardClaimStatus::Delivered, RewardClaimStatus::RejectedOnHold],
                RewardClaimStatus::Ordered => [RewardClaimStatus::Delivered, RewardClaimStatus::RejectedOnHold],
                RewardClaimStatus::RejectedOnHold => [RewardClaimStatus::Approved],
                default => [],
            };

            $this->assertCanTransition($locked->status, $targetStatus, $allowed, 'Reward claim');

            $before = ['status' => $locked->status->value];

            $locked->update([
                'status' => $targetStatus,
                'verified_by' => $locked->verified_by ?? $actor->id,
                'approved_by' => $targetStatus === RewardClaimStatus::Approved ? $actor->id : $locked->approved_by,
                'approved_at' => $targetStatus === RewardClaimStatus::Approved ? now() : $locked->approved_at,
                'delivery_proof' => $deliveryProof ?: $locked->delivery_proof,
                'remarks' => $reason,
            ]);

            $this->recordAudit(
                action: 'REWARD_CLAIM_UPDATED',
                entityType: RewardClaim::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->only(['status', 'delivery_proof', 'remarks']),
                reason: $reason,
            );

            return $this->ok("Reward claim #{$locked->id} updated to {$targetStatus->label()}.", $locked->fresh());
        });
    }
}
