<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateLoan;
use App\Models\CompanySettings;
use App\Models\DeductionRule;
use App\Models\User;
use App\Support\ServiceResult;

class DeductionService extends BaseService
{
    /**
     * Create or update a statutory TDS / deduction rule (Super Admin / Finance Admin).
     *
     * @param  array<string, mixed>  $data
     */
    public function saveRule(User $actor, array $data, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.edit')) {
            throw new UnauthorizedActionException('You do not have permission to manage deduction rules.');
        }

        return $this->runInTransaction(function () use ($actor, $data, $reason): ServiceResult {
            $code = strtoupper(trim((string) $data['code']));
            $ruleType = strtoupper(trim((string) $data['rule_type']));

            if ($ruleType === 'PROCESSING' && ! $actor->hasRole(UserRole::SuperAdmin)) {
                throw new UnauthorizedActionException('Only Super Admin can configure processing charges.');
            }

            $existing = DeductionRule::query()->where('code', $code)->first();
            $before = $existing?->toArray();

            $rule = DeductionRule::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name' => trim((string) $data['name']),
                    'rule_type' => $ruleType,
                    'rate_percent' => round((float) $data['rate_percent'], 2),
                    'min_threshold_amount' => round((float) ($data['min_threshold_amount'] ?? 0), 2),
                    'requires_pan' => (bool) ($data['requires_pan'] ?? true),
                    'higher_rate_without_pan' => round((float) ($data['higher_rate_without_pan'] ?? 0), 2),
                    'is_active' => (bool) ($data['is_active'] ?? false),
                    'notes' => $data['notes'] ?? null,
                    'updated_by' => $actor->id,
                ]
            );

            $this->recordAudit(
                action: 'DEDUCTION_RULE_SAVED',
                entityType: DeductionRule::class,
                entityId: $rule->id,
                before: $before,
                after: $rule->toArray(),
                reason: $reason,
            );

            return $this->ok("Deduction rule {$rule->code} saved.", $rule);
        });
    }

    public function deleteRule(User $actor, DeductionRule $rule): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.delete') && ! $actor->canAccess('module.accounts.edit')) {
            throw new UnauthorizedActionException('You do not have permission to delete deduction rules.');
        }

        return $this->runInTransaction(function () use ($rule): ServiceResult {
            $before = $rule->toArray();
            $code = $rule->code;
            $ruleId = $rule->id;
            $rule->delete();

            $this->recordAudit(
                action: 'DEDUCTION_RULE_DELETED',
                entityType: DeductionRule::class,
                entityId: $ruleId,
                before: $before,
                reason: "Deleted deduction rule {$code}",
            );

            return $this->ok("Deduction rule {$code} deleted.");
        });
    }

    /**
     * Record a contractual associate loan/advance requiring explicit written consent reference.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordLoan(User $actor, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.create')) {
            throw new UnauthorizedActionException('You do not have permission to record contractual loans.');
        }

        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $associate = Associate::query()->findOrFail((int) $data['associate_id']);
            $principal = round((float) $data['principal_amount'], 2);
            $installment = round((float) $data['installment_amount'], 2);

            if ($installment <= 0.0 || $installment > $principal) {
                throw new BusinessRuleException('Loan installment must be positive and cannot exceed principal.', 'INVALID_LOAN_INSTALLMENT');
            }

            $loanCode = 'LN-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4));

            $loan = AssociateLoan::query()->create([
                'associate_id' => $associate->id,
                'loan_code' => $loanCode,
                'principal_amount' => $principal,
                'balance_amount' => $principal,
                'installment_amount' => $installment,
                'consent_reference' => trim((string) $data['consent_reference']),
                'status' => 'ACTIVE',
                'created_by' => $actor->id,
            ]);

            $this->recordAudit(
                action: 'ASSOCIATE_LOAN_CREATED',
                entityType: AssociateLoan::class,
                entityId: $loan->id,
                after: $loan->toArray(),
                reason: 'Contractual consent ref: '.$loan->consent_reference,
            );

            return $this->ok("Loan {$loanCode} recorded for {$associate->associate_code}.", $loan, 201);
        });
    }

    /**
     * Compute TDS, processing fee, and contractual loan deductions for a positive payout total.
     *
     * @return array{tds_amount: float, processing_charge: float, loan_deduction: float}
     */
    public function calculateDeductions(Associate $associate, float $totalIncome, CompanySettings $settings): array
    {
        if ($totalIncome <= 0.0) {
            return ['tds_amount' => 0.0, 'processing_charge' => 0.0, 'loan_deduction' => 0.0];
        }

        $activeRules = DeductionRule::query()->where('is_active', true)->get();
        $hasPan = ! empty($associate->pan_encrypted);

        $tds = 0.0;
        $processing = 0.0;

        foreach ($activeRules as $rule) {
            if ($totalIncome < (float) $rule->min_threshold_amount) {
                continue;
            }

            if ($rule->rule_type === 'TDS') {
                $rate = ($rule->requires_pan && ! $hasPan && (float) $rule->higher_rate_without_pan > 0)
                    ? (float) $rule->higher_rate_without_pan
                    : (float) $rule->rate_percent;
                $tds += round(($totalIncome * $rate) / 100, 2);
            } elseif ($rule->rule_type === 'PROCESSING' && $settings->processing_charge_enabled) {
                $processing += round(($totalIncome * (float) $rule->rate_percent) / 100, 2);
            }
        }

        $remainingAfterTax = max(0.0, round($totalIncome - $tds - $processing, 2));
        $loanDeduction = 0.0;

        if ($remainingAfterTax > 0.0) {
            $activeLoans = AssociateLoan::query()
                ->where('associate_id', $associate->id)
                ->where('status', 'ACTIVE')
                ->where('balance_amount', '>', 0)
                ->whereNotNull('consent_reference')
                ->orderBy('id')
                ->get();

            foreach ($activeLoans as $loan) {
                if ($remainingAfterTax <= 0.0) {
                    break;
                }
                $deduct = min((float) $loan->balance_amount, (float) $loan->installment_amount, $remainingAfterTax);
                $loanDeduction += round($deduct, 2);
                $remainingAfterTax = max(0.0, round($remainingAfterTax - $deduct, 2));
            }
        }

        return [
            'tds_amount' => round($tds, 2),
            'processing_charge' => round($processing, 2),
            'loan_deduction' => round($loanDeduction, 2),
        ];
    }
}
