<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\KycStatus;
use App\Enums\PayoutStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateLoan;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\User;
use App\Support\ServiceResult;

class PayoutBatchService extends BaseService
{
    public function __construct(
        private readonly DeductionService $deductionService,
    ) {}

    /**
     * Build a draft payout batch from all APPROVED commission entries and unresolved carry-forwards.
     */
    public function createDraftBatch(
        User $actor,
        string $periodStart,
        string $periodEnd,
        ?string $notes = null,
        bool $filterByPeriodDates = false,
    ): ServiceResult {
        if (! $actor->canAccess('module.accounts.create') && ! $actor->canAccess('btn.payout_authorize')) {
            throw new UnauthorizedActionException('You do not have permission to generate payout batches.');
        }

        return $this->runInTransaction(function () use ($actor, $periodStart, $periodEnd, $notes, $filterByPeriodDates): ServiceResult {
            $settings = CompanySettings::query()->latest('policy_version')->firstOrFail();

            if (! $settings->live_payout_enabled) {
                throw new BusinessRuleException(
                    'Cannot create payout batches while Company Policy is NEEDS_CONFIGURATION (enable live payouts first).',
                    'NEEDS_CONFIGURATION',
                );
            }

            $approvedLedgersQuery = CommissionLedger::query()
                ->whereNull('payout_batch_id')
                ->where('status', CommissionStatus::Approved->value);

            if ($filterByPeriodDates) {
                $approvedLedgersQuery
                    ->whereDate('created_at', '>=', $periodStart)
                    ->whereDate('created_at', '<=', $periodEnd);
            }

            $approvedLedgers = $approvedLedgersQuery->lockForUpdate()->get();

            $unrolledCarryLines = PayoutLine::query()
                ->where('carry_forward', '!=', 0)
                ->where('paid_status', '!=', 'CANCELLED')
                ->whereNull('rolled_into_batch_id')
                ->whereHas('batch', fn ($q) => $q->where('status', '!=', PayoutStatus::Cancelled->value))
                ->lockForUpdate()
                ->get();

            $associateIds = $approvedLedgers->pluck('associate_id')
                ->merge($unrolledCarryLines->pluck('associate_id'))
                ->unique()
                ->values();

            if ($associateIds->isEmpty()) {
                throw new BusinessRuleException(
                    'No approved commission entries or pending carry-forward balances are ready for payout.',
                    'EMPTY_PAYOUT_BATCH',
                );
            }

            $batchCode = app(IdFormatService::class)->generate(
                'payout',
                fn (string $code): bool => PayoutBatch::query()->where('batch_code', $code)->exists(),
            );

            $batch = PayoutBatch::query()->create([
                'batch_code' => $batchCode,
                'period_start' => $periodStart,
                'period_end' => $periodEnd,
                'status' => PayoutStatus::Draft,
                'notes' => $notes,
                'created_by' => $actor->id,
            ]);

            $totalGross = 0.0;
            $totalDeductions = 0.0;
            $totalPayable = 0.0;

            foreach ($associateIds as $assocId) {
                $associate = Associate::query()->findOrFail($assocId);
                $rows = $approvedLedgers->where('associate_id', $assocId);
                $priorCarries = $unrolledCarryLines->where('associate_id', $assocId);

                $direct = round((float) $rows->where('income_type', IncomeType::Direct)->sum('amount'), 2);
                $team = round((float) $rows->where('income_type', IncomeType::Team)->sum('amount'), 2);
                $adjustmentsAndReversals = round((float) $rows->whereIn('income_type', [IncomeType::Reversal, IncomeType::Adjustment])->sum('amount'), 2);
                $priorCarrySum = round((float) $priorCarries->sum('carry_forward'), 2);

                $backForward = round($priorCarrySum + $adjustmentsAndReversals, 2);
                $totalIncome = round($direct + $team + $backForward, 2);

                $kycAndBankOk = $associate->isActive()
                    && $associate->kyc_status === KycStatus::Verified
                    && ($associate->bank_verified_at !== null || ! empty($associate->ifsc_code));

                $tds = 0.0;
                $proc = 0.0;
                $loan = 0.0;
                $payable = 0.0;
                $carryForward = 0.0;
                $paidStatus = 'READY';
                $remarks = null;

                if (! $kycAndBankOk) {
                    $carryForward = $totalIncome;
                    $paidStatus = 'ON_HOLD';
                    $remarks = 'Held: KYC & verified bank account required.';
                } elseif ($totalIncome <= 0.0) {
                    $carryForward = $totalIncome;
                    $paidStatus = 'CARRY_FORWARD';
                    $remarks = 'Net balance non-positive after reversal/adjustment.';
                } else {
                    $deductions = $this->deductionService->calculateDeductions($associate, $totalIncome, $settings);
                    $tds = $deductions['tds_amount'];
                    $proc = $deductions['processing_charge'];
                    $loan = $deductions['loan_deduction'];
                    $netAfterDeductions = round($totalIncome - $tds - $proc - $loan, 2);

                    if ($netAfterDeductions < (float) $settings->min_payout_threshold || $netAfterDeductions <= 0.0) {
                        $tds = 0.0;
                        $proc = 0.0;
                        $loan = 0.0;
                        $carryForward = $totalIncome;
                        $paidStatus = 'CARRY_FORWARD';
                        $remarks = 'Below min threshold (₹'.number_format((float) $settings->min_payout_threshold).').';
                    } else {
                        $payable = $netAfterDeductions;
                        $paidStatus = 'READY';
                    }
                }

                PayoutLine::query()->create([
                    'payout_batch_id' => $batch->id,
                    'associate_id' => $associate->id,
                    'direct_income' => $direct,
                    'team_income' => $team,
                    'back_forward' => $backForward,
                    'total_income' => $totalIncome,
                    'tds_amount' => $tds,
                    'processing_charge' => $proc,
                    'loan_deduction' => $loan,
                    'payable_amount' => $payable,
                    'carry_forward' => $carryForward,
                    'paid_status' => $paidStatus,
                    'remarks' => $remarks,
                ]);

                $totalGross += $totalIncome;
                $totalDeductions += ($tds + $proc + $loan);
                $totalPayable += $payable;
            }

            if ($approvedLedgers->isNotEmpty()) {
                CommissionLedger::query()
                    ->whereIn('id', $approvedLedgers->pluck('id')->all())
                    ->update([
                        'payout_batch_id' => $batch->id,
                        'status' => CommissionStatus::Payable->value,
                    ]);
            }

            if ($unrolledCarryLines->isNotEmpty()) {
                PayoutLine::query()
                    ->whereIn('id', $unrolledCarryLines->pluck('id')->all())
                    ->update(['rolled_into_batch_id' => $batch->id]);
            }

            $batch->update([
                'total_gross_amount' => round($totalGross, 2),
                'total_deductions' => round($totalDeductions, 2),
                'total_payable' => round($totalPayable, 2),
            ]);

            $this->recordAudit(
                action: 'PAYOUT_BATCH_CREATED',
                entityType: PayoutBatch::class,
                entityId: $batch->id,
                after: $batch->toArray(),
                reason: $notes ?: "Draft batch created by {$actor->name}",
            );

            return $this->ok("Payout batch {$batchCode} generated ({$associateIds->count()} associate lines, Payable: ₹".number_format($totalPayable, 2).').', $batch->fresh(), 201);
        });
    }

    /**
     * Super Admin final authorization before Finance disburses bank transfers (A15).
     */
    public function authorizeBatch(User $actor, PayoutBatch $batch, string $reason): ServiceResult
    {
        if (! $actor->canAccess('btn.payout_authorize')) {
            throw new UnauthorizedActionException('You do not have permission to authorize payout batches.');
        }

        return $this->runInTransaction(function () use ($actor, $batch, $reason): ServiceResult {
            $locked = PayoutBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if (! in_array($locked->status, [PayoutStatus::Draft, PayoutStatus::PendingApproval], true)) {
                throw new BusinessRuleException("Batch {$locked->batch_code} cannot be authorized from {$locked->status->label()}.", 'INVALID_BATCH_STATE');
            }

            $before = ['status' => $locked->status->value];

            $locked->update([
                'status' => PayoutStatus::Approved,
                'authorized_by' => $actor->id,
                'authorized_at' => now(),
            ]);

            $this->recordAudit(
                action: 'PAYOUT_BATCH_AUTHORIZED',
                entityType: PayoutBatch::class,
                entityId: $locked->id,
                before: $before,
                after: ['status' => PayoutStatus::Approved->value, 'authorized_by' => $actor->id],
                reason: $reason,
            );

            return $this->ok("Payout batch {$locked->batch_code} authorized for disbursement.", $locked->fresh());
        });
    }

    /**
     * Record individual payout line transfer confirmation (`PAID` / `FAILED` / `ON_HOLD`).
     */
    public function recordDisbursement(
        User $actor,
        PayoutLine $line,
        string $paidStatus,
        ?string $paymentMode,
        ?string $bankReference,
        ?string $remarks = null,
    ): ServiceResult {
        if (! $actor->canAccess('module.accounts.approve')) {
            throw new UnauthorizedActionException('You do not have permission to record payout disbursements.');
        }

        return $this->runInTransaction(function () use ($line, $paidStatus, $paymentMode, $bankReference, $remarks): ServiceResult {
            $lockedLine = PayoutLine::query()->with('batch')->lockForUpdate()->findOrFail($line->id);
            $batch = $lockedLine->batch;

            if (! in_array($batch->status, [PayoutStatus::Approved, PayoutStatus::Processing, PayoutStatus::Paid], true)) {
                throw new BusinessRuleException('Super Admin authorization is required before recording bank disbursements.', 'BATCH_NOT_AUTHORIZED');
            }

            if ($lockedLine->paid_status === 'PAID') {
                throw new BusinessRuleException('This payout line is already marked PAID.', 'LINE_ALREADY_PAID');
            }

            $targetStatus = strtoupper($paidStatus);
            if ($targetStatus === 'PAID' && (float) $lockedLine->payable_amount <= 0.0) {
                throw new BusinessRuleException('Zero-payable or carry-forward lines cannot be marked PAID.', 'ZERO_PAYABLE_LINE');
            }

            $before = $lockedLine->only(['paid_status', 'bank_reference']);

            $lockedLine->update([
                'paid_status' => $targetStatus,
                'payment_mode' => $paymentMode,
                'bank_reference' => $bankReference,
                'paid_at' => $targetStatus === 'PAID' ? now() : null,
                'remarks' => $remarks ?? $lockedLine->remarks,
            ]);

            if ($targetStatus === 'PAID') {
                // Settle proportional loan balances cleanly
                $remainingLoanToApply = (float) $lockedLine->loan_deduction;
                if ($remainingLoanToApply > 0.0) {
                    $loans = AssociateLoan::query()
                        ->where('associate_id', $lockedLine->associate_id)
                        ->where('status', 'ACTIVE')
                        ->where('balance_amount', '>', 0)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    foreach ($loans as $loan) {
                        if ($remainingLoanToApply <= 0.0) {
                            break;
                        }
                        $apply = min((float) $loan->balance_amount, $remainingLoanToApply);
                        $newBalance = max(0.0, round((float) $loan->balance_amount - $apply, 2));
                        $loan->update([
                            'balance_amount' => $newBalance,
                            'status' => $newBalance <= 0.0 ? 'SETTLED' : 'ACTIVE',
                        ]);
                        $remainingLoanToApply = round($remainingLoanToApply - $apply, 2);
                    }
                }

                CommissionLedger::query()
                    ->where('payout_batch_id', $batch->id)
                    ->where('associate_id', $lockedLine->associate_id)
                    ->where('status', CommissionStatus::Payable->value)
                    ->update(['status' => CommissionStatus::Paid->value]);
            }

            $unsettledReady = PayoutLine::query()
                ->where('payout_batch_id', $batch->id)
                ->whereIn('paid_status', ['READY', 'PENDING'])
                ->exists();

            $batch->update([
                'status' => $unsettledReady ? PayoutStatus::Processing : PayoutStatus::Paid,
            ]);

            $this->recordAudit(
                action: 'PAYOUT_LINE_UPDATED',
                entityType: PayoutLine::class,
                entityId: $lockedLine->id,
                before: $before,
                after: $lockedLine->only(['paid_status', 'bank_reference', 'paid_at']),
                reason: $remarks ?? "Updated to {$targetStatus}",
            );

            return $this->ok("Payout line #{$lockedLine->id} updated to {$targetStatus}.", $lockedLine->fresh());
        });
    }

    /**
     * Reverse a generated closing / payout batch if no line has been paid out yet.
     */
    public function reverseBatch(User $actor, PayoutBatch $batch, ?string $reason = null): ServiceResult
    {
        if (! $actor->canAccess('btn.reverse')) {
            throw new UnauthorizedActionException('You do not have permission to reverse closing batches.');
        }

        return $this->runInTransaction(function () use ($actor, $batch, $reason): ServiceResult {
            $lockedBatch = PayoutBatch::query()->lockForUpdate()->findOrFail($batch->id);

            if ($lockedBatch->status === PayoutStatus::Cancelled) {
                throw new BusinessRuleException('This closing period is already reversed.', 'ALREADY_REVERSED');
            }

            if ($lockedBatch->status === PayoutStatus::Paid) {
                throw new BusinessRuleException('Fully paid closing batches cannot be reversed.', 'BATCH_ALREADY_PAID');
            }

            $hasPaidLines = PayoutLine::query()
                ->where('payout_batch_id', $lockedBatch->id)
                ->where('paid_status', 'PAID')
                ->exists();

            if ($hasPaidLines) {
                throw new BusinessRuleException(
                    'Cannot reverse closing because one or more payout lines are already marked PAID.',
                    'LINES_ALREADY_PAID',
                );
            }

            CommissionLedger::query()
                ->where('payout_batch_id', $lockedBatch->id)
                ->update([
                    'payout_batch_id' => null,
                    'status' => CommissionStatus::Approved->value,
                ]);

            PayoutLine::query()
                ->where('rolled_into_batch_id', $lockedBatch->id)
                ->update(['rolled_into_batch_id' => null]);

            PayoutLine::query()
                ->where('payout_batch_id', $lockedBatch->id)
                ->update([
                    'paid_status' => 'CANCELLED',
                    'carry_forward' => 0,
                    'remarks' => 'Reversed with closing batch '.$lockedBatch->batch_code,
                ]);

            $before = $lockedBatch->only(['status', 'notes']);

            $lockedBatch->update([
                'status' => PayoutStatus::Cancelled,
                'notes' => trim(($lockedBatch->notes ? $lockedBatch->notes.' | ' : '').'Reversed by '.$actor->name.($reason ? ": {$reason}" : '')),
            ]);

            $this->recordAudit(
                action: 'PAYOUT_BATCH_REVERSED',
                entityType: PayoutBatch::class,
                entityId: $lockedBatch->id,
                before: $before,
                after: $lockedBatch->only(['status', 'notes']),
                reason: $reason ?? 'Closing reversed from Accounts module',
            );

            return $this->ok("Closing {$lockedBatch->batch_code} reversed and commissions restored.", $lockedBatch->fresh());
        });
    }
}
