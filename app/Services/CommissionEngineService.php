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

    /**
     * Build a deterministic direct commission calculation preview for an eligible booking.
     * Calculates strictly on verified customer payment delta using the resolved plot/project/associate commission rate.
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
     *     resolved_rate: float,
     *     lines: array<int, array<string, mixed>>
     * }
     */
    public function previewDistribution(Booking $booking, bool $simulateVolumeCredit = false): array
    {
        $booking->loadMissing(['seller.user', 'plot.project', 'lead']);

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
        $effectiveCap = (float) $settings->max_commission_cap > 0
            ? min((float) $settings->max_commission_cap, 100.00)
            : 100.00;
        $maxChainPayout = round(($commissionBase * $effectiveCap) / 100, 2);

        $seller = Associate::query()->with('user')->findOrFail($booking->seller_associate_id);

        $rawRate = $booking->resolvedCommissionRate((float) ($settings->default_commission_rate ?? 5.00));
        $sellerRate = min(max(0.0, $rawRate), $effectiveCap);
        $sellerAmount = round(($commissionBase * $sellerRate) / 100, 2);

        $rateSource = match (true) {
            $booking->commission_rate !== null => 'Booking Rate Snapshot',
            $booking->plot?->commission_rate !== null => 'Plot Commission Rate',
            $booking->plot?->project?->commission_rate !== null => 'Project Commission Rate',
            $seller->commission_rate !== null => 'Associate Base Rate',
            default => 'Company Default Rate',
        };

        $lines = [[
            'associate_id' => $seller->id,
            'associate_code' => $seller->associate_code,
            'associate_name' => $seller->user?->name ?? 'Associate',
            'upline_depth' => 0,
            'income_type' => IncomeType::Direct,
            'rank_level' => 0,
            'rank_name' => $rateSource,
            'rank_snapshot_rate' => $sellerRate,
            'allocated_rate_below' => 0.0,
            'differential_rate' => $sellerRate,
            'commission_base' => $commissionBase,
            'amount' => $sellerAmount,
            'note' => "{$rateSource} ({$sellerRate}%)",
        ]];

        return [
            'booking' => $booking,
            'settings' => $settings,
            'commission_base' => $commissionBase,
            'effective_cap' => $effectiveCap,
            'max_chain_payout' => $maxChainPayout,
            'total_payout' => $sellerAmount,
            'company_retained' => max(0.0, round($commissionBase - $sellerAmount, 2)),
            'using_draft_slabs' => false,
            'resolved_rate' => $sellerRate,
            'lines' => $lines,
        ];
    }

    /**
     * Persist idempotent Direct CommissionLedger entries for an eligible booking inside a transaction.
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
            $preview = $this->previewDistribution($lockedBooking);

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
                    'commission_rate' => $preview['resolved_rate'],
                    'total_payout' => $preview['total_payout'],
                    'policy_version' => $settings->policy_version,
                    'status' => $initialStatus->value,
                ],
                reason: "Generated by {$actor->name}",
            );

            return $this->ok(
                "Generated {$createdCount} direct commission entry for {$lockedBooking->booking_number} @ {$preview['resolved_rate']}% (Total: ₹".number_format($preview['total_payout'], 2).').',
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
