<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\HasStatusTransitions;

class CommissionEngineService extends BaseService
{
    use HasStatusTransitions;

    public function __construct(
        private readonly BusinessVolumeService $volumeService,
        private readonly RankQualificationService $rankService,
    ) {}

    /**
     * Build a deterministic differential commission calculation preview for an eligible booking.
     * Pure calculation (does not persist rows). Enforces 18% V1 hard cap and zero branch leakage.
     *
     * @return array{
     *     booking: Booking,
     *     settings: CompanySettings,
     *     commission_base: float,
     *     effective_cap: float,
     *     max_chain_payout: float,
     *     total_payout: float,
     *     company_retained: float,
     *     using_draft_slabs: bool,
     *     lines: array<int, array<string, mixed>>
     * }
     */
    public function previewDistribution(Booking $booking, bool $simulateVolumeCredit = false): array
    {
        $booking->loadMissing(['seller.user', 'seller.sponsor', 'plot.project', 'lead']);

        if (! $booking->isCommissionEligible()) {
            throw new BusinessRuleException(
                "Booking {$booking->booking_number} has no customer payments eligible for commission calculation yet.",
                'SALE_NOT_ELIGIBLE',
            );
        }

        $totalPaid = round($booking->totalVerifiedPaidAmount(), 2);
        if ($totalPaid <= 0.0) {
            throw new BusinessRuleException(
                "Booking {$booking->booking_number} has zero customer payments recorded.",
                'NO_PAID_AMOUNT',
            );
        }

        $alreadyCommissioned = round((float) CommissionLedger::query()
            ->where('booking_id', $booking->id)
            ->where('income_type', IncomeType::Direct->value)
            ->where('status', '!=', CommissionStatus::Reversed->value)
            ->sum('commission_base'), 2);

        $uncommissionedDelta = round($totalPaid - $alreadyCommissioned, 2);
        $commissionBase = $uncommissionedDelta > 0.0 ? $uncommissionedDelta : $totalPaid;

        $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();
        $effectiveCap = min((float) $settings->max_commission_cap, 18.00);
        $maxChainPayout = round(($commissionBase * $effectiveCap) / 100, 2);

        $pendingVolume = $simulateVolumeCredit && $uncommissionedDelta > 0.0 ? $uncommissionedDelta : 0.0;

        $seller = Associate::query()->with(['user', 'sponsor'])->findOrFail($booking->seller_associate_id);

        if ($seller->isLeadershipAccount()) {
            throw new BusinessRuleException(
                'Director and Company ID accounts cannot sell plots directly.',
                'LEADERSHIP_CANNOT_SELL',
            );
        }

        $lines = [];
        $allocatedRateBelow = 0.0;
        $totalPayout = 0.0;
        $usingDraft = false;

        // 1. Direct Seller (depth = 0)
        $sellerEval = $this->rankService->evaluateAssociate(
            associate: $seller,
            settings: $settings,
            allowDraftFallback: true,
            additionalSelfVolume: $pendingVolume,
            additionalGroupVolume: 0.0,
        );
        $usingDraft = $usingDraft || $sellerEval['using_draft_slabs'];

        $sellerRate = min($sellerEval['rate'], $effectiveCap);
        $sellerAmount = round(($commissionBase * $sellerRate) / 100, 2);

        $lines[] = [
            'associate_id' => $seller->id,
            'associate_code' => $seller->associate_code,
            'associate_name' => $seller->user?->name ?? 'Associate',
            'upline_depth' => 0,
            'income_type' => IncomeType::Direct,
            'rank_level' => $sellerEval['rank_level'],
            'rank_name' => $sellerEval['name'],
            'rank_snapshot_rate' => $sellerRate,
            'allocated_rate_below' => 0.0,
            'differential_rate' => $sellerRate,
            'commission_base' => $commissionBase,
            'amount' => $sellerAmount,
            'note' => $sellerEval['reason'],
        ];

        $allocatedRateBelow = $sellerRate;
        $totalPayout += $sellerAmount;

        // 2. Upline Differential Chain (nearest-to-farthest with cycle guard)
        $visited = [$seller->id => true];
        $current = $seller->sponsor_id ? Associate::query()->with('user')->find($seller->sponsor_id) : null;
        $depth = 1;

        while ($current !== null) {
            if (isset($visited[$current->id])) {
                break;
            }
            $visited[$current->id] = true;

            if ($current->isLeadershipAccount()) {
                $current = $current->sponsor_id ? Associate::query()->with('user')->find($current->sponsor_id) : null;

                continue;
            }

            $eval = $this->rankService->evaluateAssociate(
                associate: $current,
                settings: $settings,
                allowDraftFallback: true,
                additionalSelfVolume: 0.0,
                additionalGroupVolume: $pendingVolume,
            );
            $usingDraft = $usingDraft || $eval['using_draft_slabs'];

            $uplineRate = min($eval['rate'], $effectiveCap);
            $diffRate = max(0.0, round($uplineRate - $allocatedRateBelow, 2));
            $amount = round(($commissionBase * $diffRate) / 100, 2);

            $lines[] = [
                'associate_id' => $current->id,
                'associate_code' => $current->associate_code,
                'associate_name' => $current->user?->name ?? 'Associate',
                'upline_depth' => $depth,
                'income_type' => IncomeType::Team,
                'rank_level' => $eval['rank_level'],
                'rank_name' => $eval['name'],
                'rank_snapshot_rate' => $uplineRate,
                'allocated_rate_below' => $allocatedRateBelow,
                'differential_rate' => $diffRate,
                'commission_base' => $commissionBase,
                'amount' => $amount,
                'note' => $diffRate > 0 ? 'Differential spread' : '0% differential (equal/lower rank)',
            ];

            if ($uplineRate > $allocatedRateBelow) {
                $allocatedRateBelow = $uplineRate;
            }
            $totalPayout += $amount;

            $depth++;
            $current = $current->sponsor_id ? Associate::query()->with('user')->find($current->sponsor_id) : null;
        }

        $leadershipOrder = [
            Associate::LEADERSHIP_COMPANY_ID,
            Associate::LEADERSHIP_DIRECTOR_2,
            Associate::LEADERSHIP_DIRECTOR_1,
        ];

        $leadershipAccounts = Associate::query()
            ->with('user')
            ->whereIn('leadership_type', $leadershipOrder)
            ->get()
            ->keyBy('leadership_type');

        $leadershipCount = 0;

        foreach ($leadershipOrder as $leadershipType) {
            $leader = $leadershipAccounts->get($leadershipType);

            if ($leader === null || ! $leader->isActive()) {
                continue;
            }

            $leaderAmount = round(($commissionBase * 1.0) / 100, 2);
            $lines[] = [
                'associate_id' => $leader->id,
                'associate_code' => $leader->associate_code,
                'associate_name' => $leader->user?->name ?? ($leader->leadershipLabel() ?? $leadershipType),
                'upline_depth' => $depth,
                'income_type' => IncomeType::Team,
                'rank_level' => 0,
                'rank_name' => $leader->leadershipLabel() ?? $leadershipType,
                'rank_snapshot_rate' => 1.0,
                'allocated_rate_below' => 0.0,
                'differential_rate' => 1.0,
                'commission_base' => $commissionBase,
                'amount' => $leaderAmount,
                'note' => 'Fixed 1% leadership share',
            ];
            $totalPayout += $leaderAmount;
            $leadershipCount++;
            $depth++;
        }

        $totalAllowedCap = $effectiveCap + ($leadershipCount * 1.0);
        $maxChainPayout = round(($commissionBase * $totalAllowedCap) / 100, 2);

        $totalPayout = round($totalPayout, 2);

        if ($totalPayout > $maxChainPayout + 0.05) {
            throw new BusinessRuleException(
                "Calculated total payout (₹{$totalPayout}) exceeds V1 cap ({$totalAllowedCap}% = ₹{$maxChainPayout}).",
                'COMMISSION_CAP_EXCEEDED',
            );
        }

        return [
            'booking' => $booking,
            'settings' => $settings,
            'commission_base' => $commissionBase,
            'effective_cap' => $totalAllowedCap,
            'max_chain_payout' => $maxChainPayout,
            'total_payout' => $totalPayout,
            'company_retained' => max(0.0, round($commissionBase - $totalPayout, 2)),
            'using_draft_slabs' => $usingDraft,
            'lines' => $lines,
        ];
    }

    /**
     * Persist idempotent CommissionLedger entries for an eligible booking inside a transaction.
     */
    public function generateForBooking(User $actor, Booking $booking): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.create') && ! $actor->canAccess('module.bookings.approve')) {
            throw new UnauthorizedActionException('You do not have permission to generate commission ledgers.');
        }

        return $this->runInTransaction(function () use ($actor, $booking): ServiceResult {
            $lockedBooking = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if (! $lockedBooking->isCommissionEligible()) {
                throw new BusinessRuleException(
                    "Booking {$lockedBooking->booking_number} is not eligible for commission generation.",
                    'SALE_NOT_ELIGIBLE',
                );
            }

            $totalPaid = round($lockedBooking->totalVerifiedPaidAmount(), 2);
            $alreadyCommissioned = round((float) CommissionLedger::query()
                ->where('booking_id', $lockedBooking->id)
                ->where('income_type', IncomeType::Direct->value)
                ->where('status', '!=', CommissionStatus::Reversed->value)
                ->sum('commission_base'), 2);

            if ($totalPaid <= $alreadyCommissioned) {
                return $this->ok("All paid amounts for {$lockedBooking->booking_number} are already commissioned.");
            }

            $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();

            if ($settings->rank_snapshot_timing !== 'pre_sale') {
                $this->volumeService->creditSaleVolume($actor, $lockedBooking);
            }

            $preview = $this->previewDistribution($lockedBooking, simulateVolumeCredit: false);

            if ($settings->rank_snapshot_timing === 'pre_sale') {
                $this->volumeService->creditSaleVolume($actor, $lockedBooking);
            }

            $createdCount = 0;
            $initialStatus = $settings->live_payout_enabled ? CommissionStatus::Eligible : CommissionStatus::Pending;
            $paidKeySuffix = number_format($totalPaid, 2, '.', '');

            foreach ($preview['lines'] as $line) {
                if ($line['amount'] <= 0.0) {
                    continue;
                }

                $idempotencyKey = "{$lockedBooking->id}:{$line['associate_id']}:{$line['income_type']->value}:paid-{$paidKeySuffix}";

                if (CommissionLedger::query()->where('idempotency_key', $idempotencyKey)->exists()) {
                    continue;
                }

                CommissionLedger::query()->create([
                    'booking_id' => $lockedBooking->id,
                    'associate_id' => $line['associate_id'],
                    'income_type' => $line['income_type'],
                    'idempotency_key' => $idempotencyKey,
                    'upline_depth' => $line['upline_depth'],
                    'rank_level' => $line['rank_level'],
                    'rank_name' => $line['rank_name'],
                    'rank_snapshot_rate' => $line['rank_snapshot_rate'],
                    'commission_base' => $line['commission_base'],
                    'allocated_rate_below' => $line['allocated_rate_below'],
                    'differential_rate' => $line['differential_rate'],
                    'amount' => $line['amount'],
                    'status' => $initialStatus,
                    'policy_version' => $settings->policy_version,
                    'created_by' => $actor->id,
                ]);

                $createdCount++;
            }

            if ($createdCount === 0) {
                return $this->ok("Commission ledgers for {$lockedBooking->booking_number} are already up to date (idempotent skip).");
            }

            $this->recordAudit(
                action: 'COMMISSION_LEDGER_GENERATED',
                entityType: Booking::class,
                entityId: $lockedBooking->id,
                after: [
                    'booking_number' => $lockedBooking->booking_number,
                    'entries_created' => $createdCount,
                    'total_payout' => $preview['total_payout'],
                    'policy_version' => $settings->policy_version,
                    'status' => $initialStatus->value,
                ],
                reason: "Generated by {$actor->name}",
            );

            return $this->ok(
                "Generated {$createdCount} commission ledger entries for {$lockedBooking->booking_number} (Total: ₹".number_format($preview['total_payout'], 2).').',
                $lockedBooking->fresh(),
                201,
            );
        });
    }

    /**
     * Approve or put On Hold a generated CommissionLedger entry (guarded by Owner Configuration switch).
     */
    public function decideEntry(User $actor, CommissionLedger $entry, string $decision, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.approve')) {
            throw new UnauthorizedActionException('You do not have permission to approve or hold commission entries.');
        }

        return $this->runInTransaction(function () use ($actor, $entry, $decision, $reason): ServiceResult {
            $locked = CommissionLedger::query()->lockForUpdate()->findOrFail($entry->id);
            $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();

            $targetStatus = match (strtoupper($decision)) {
                'APPROVE' => CommissionStatus::Approved,
                'HOLD' => CommissionStatus::OnHold,
                default => throw new BusinessRuleException('Unsupported commission decision.', 'INVALID_DECISION'),
            };

            if ($targetStatus === CommissionStatus::Approved && ! $settings->live_payout_enabled) {
                throw new BusinessRuleException(
                    'Cannot approve live commission payouts while Company Policy is NEEDS_CONFIGURATION (enable live payouts in Owner Policy Settings first).',
                    'NEEDS_CONFIGURATION',
                );
            }

            $allowed = match ($locked->status) {
                CommissionStatus::Pending, CommissionStatus::Eligible => [CommissionStatus::Approved, CommissionStatus::OnHold],
                CommissionStatus::OnHold => [CommissionStatus::Approved],
                default => [],
            };

            $this->assertCanTransition($locked->status, $targetStatus, $allowed, 'Commission entry');

            $before = ['status' => $locked->status->value];

            $locked->update([
                'status' => $targetStatus,
                'decision_reason' => $reason,
                'approved_by' => $targetStatus === CommissionStatus::Approved ? $actor->id : null,
                'approved_at' => $targetStatus === CommissionStatus::Approved ? now() : null,
            ]);

            $this->recordAudit(
                action: 'COMMISSION_ENTRY_DECIDED',
                entityType: CommissionLedger::class,
                entityId: $locked->id,
                before: $before,
                after: ['status' => $targetStatus->value, 'amount' => $locked->amount],
                reason: $reason,
            );

            return $this->ok("Commission entry #{$locked->id} marked {$targetStatus->label()}.", $locked->fresh());
        });
    }
}
