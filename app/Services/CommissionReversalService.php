<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\User;
use App\Support\ServiceResult;

class CommissionReversalService extends BaseService
{
    /**
     * Post non-destructive negative REVERSAL entries in business volume and commission ledgers (A14).
     * Never deletes original financial ledger rows.
     */
    public function reverseForBooking(
        User $actor,
        Booking $booking,
        string $reason,
        ?float $reversalRatio = null,
    ): ServiceResult {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin, UserRole::SalesAdmin)) {
            throw new UnauthorizedActionException('You do not have permission to post commission reversals.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $reason, $reversalRatio): ServiceResult {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            $ratio = $reversalRatio !== null ? max(0.0, min(1.0, $reversalRatio)) : 1.0;
            if ($ratio <= 0.0) {
                throw new BusinessRuleException('Reversal ratio must be greater than zero.', 'INVALID_REVERSAL_RATIO');
            }

            // 1. Reverse Business Volume (Self & Group deltas) without deleting original credits
            $credits = AssociateBusinessLedger::query()
                ->where('booking_id', $locked->id)
                ->where('entry_type', 'CREDIT')
                ->get();

            $reversedVolumeCount = 0;
            foreach ($credits as $credit) {
                $alreadyReversed = AssociateBusinessLedger::query()
                    ->where('booking_id', $locked->id)
                    ->where('associate_id', $credit->associate_id)
                    ->where('entry_type', 'REVERSAL')
                    ->exists();

                if ($alreadyReversed) {
                    continue;
                }

                AssociateBusinessLedger::query()->create([
                    'associate_id' => $credit->associate_id,
                    'booking_id' => $locked->id,
                    'self_business_delta' => -round((float) $credit->self_business_delta * $ratio, 2),
                    'group_business_delta' => -round((float) $credit->group_business_delta * $ratio, 2),
                    'period_key' => $credit->period_key,
                    'entry_type' => 'REVERSAL',
                    'reversal_of_id' => $credit->id,
                    'notes' => $reason,
                    'created_by' => $actor->id,
                ]);
                $reversedVolumeCount++;
            }

            // 2. Reverse Commission Ledger entries without deleting original rows
            $originals = CommissionLedger::query()
                ->where('booking_id', $locked->id)
                ->whereIn('income_type', [IncomeType::Direct->value, IncomeType::Team->value])
                ->get();

            $reversedCommissionCount = 0;
            $reversalTotal = 0.0;

            foreach ($originals as $entry) {
                $reversalKey = "REV:{$locked->id}:{$entry->associate_id}:{$entry->income_type->value}";

                if (CommissionLedger::query()->where('idempotency_key', $reversalKey)->exists()) {
                    continue;
                }

                $reverseAmount = -round((float) $entry->amount * $ratio, 2);
                $isUnpaid = in_array($entry->status, [
                    CommissionStatus::Pending,
                    CommissionStatus::Eligible,
                    CommissionStatus::OnHold,
                    CommissionStatus::Approved,
                ], true) && $entry->payout_batch_id === null;

                if ($isUnpaid && abs($ratio - 1.0) < 0.001) {
                    // Mark unpaid original as Reversed so it never enters a PayoutBatch, and log balanced REVERSAL entry
                    $entry->update([
                        'status' => CommissionStatus::Reversed,
                        'decision_reason' => $reason,
                    ]);
                    $revStatus = CommissionStatus::Reversed;
                } else {
                    // Paid / In-Batch / Partial reversal creates an APPROVED clawback entry for the next PayoutBatch
                    $revStatus = CommissionStatus::Approved;
                }

                CommissionLedger::query()->create([
                    'booking_id' => $locked->id,
                    'associate_id' => $entry->associate_id,
                    'income_type' => IncomeType::Reversal,
                    'idempotency_key' => $reversalKey,
                    'upline_depth' => $entry->upline_depth,
                    'rank_level' => $entry->rank_level,
                    'rank_name' => $entry->rank_name,
                    'rank_snapshot_rate' => $entry->rank_snapshot_rate,
                    'commission_base' => $entry->commission_base,
                    'allocated_rate_below' => $entry->allocated_rate_below,
                    'differential_rate' => $entry->differential_rate,
                    'amount' => $reverseAmount,
                    'status' => $revStatus,
                    'policy_version' => $entry->policy_version,
                    'reversal_of_id' => $entry->id,
                    'decision_reason' => $reason,
                    'approved_by' => $actor->id,
                    'approved_at' => now(),
                    'created_by' => $actor->id,
                ]);

                $reversedCommissionCount++;
                $reversalTotal += $reverseAmount;
            }

            if ($reversedVolumeCount === 0 && $reversedCommissionCount === 0) {
                return $this->ok("No active business or commission credits remained to reverse for {$locked->booking_number}.");
            }

            $this->recordAudit(
                action: 'BOOKING_COMMISSION_REVERSED',
                entityType: Booking::class,
                entityId: $locked->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'ratio' => $ratio,
                    'volume_reversals' => $reversedVolumeCount,
                    'commission_reversals' => $reversedCommissionCount,
                    'reversal_total' => round($reversalTotal, 2),
                ],
                reason: $reason,
            );

            return $this->ok(
                "Posted {$reversedCommissionCount} commission reversal(s) & {$reversedVolumeCount} volume reversal(s) for {$locked->booking_number}.",
                $locked->fresh(),
            );
        });
    }
}
