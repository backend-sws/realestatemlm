<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AssociateAdvanceTransaction;
use App\Models\AssociateLoan;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdvanceManagementController extends Controller
{
    public function payment(): View
    {
        return view('admin.advance.payment', [
            'kpis' => $this->getKpis(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
            'recentAdvances' => AssociateAdvanceTransaction::query()
                ->with('associate.user')
                ->where('type', 'ADVANCE')
                ->latest('payment_date')
                ->latest('id')
                ->limit(25)
                ->get(),
        ]);
    }

    public function storePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', 'string', 'in:CASH,BANK_TRANSFER,UPI,CHEQUE,NEFT_IMPS'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $associate = Associate::query()->findOrFail($validated['associate_id']);
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($request, $associate, $validated, $amount): void {
            $loanCode = 'ADV-'.now()->format('Ymd').'-'.strtoupper(substr(uniqid(), -4));

            $loan = AssociateLoan::query()->create([
                'associate_id' => $associate->id,
                'loan_code' => $loanCode,
                'principal_amount' => $amount,
                'balance_amount' => $amount,
                'installment_amount' => $amount,
                'consent_reference' => $validated['transaction_ref'] ?: $loanCode,
                'status' => 'ACTIVE',
                'created_by' => $request->user()->id,
            ]);

            $tx = AssociateAdvanceTransaction::query()->create([
                'associate_id' => $associate->id,
                'associate_loan_id' => $loan->id,
                'type' => 'ADVANCE',
                'amount' => $amount,
                'payment_date' => $validated['payment_date'],
                'payment_mode' => $validated['payment_mode'],
                'transaction_ref' => $validated['transaction_ref'] ?? null,
                'notes' => $validated['notes'] ?? "Advance issued ({$loanCode})",
                'created_by' => $request->user()->id,
            ]);

            AuditLog::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'ADVANCE_PAYMENT_ISSUED',
                'entity_type' => AssociateAdvanceTransaction::class,
                'entity_id' => $tx->id,
                'after_state' => ['associate_code' => $associate->associate_code, 'amount' => $amount, 'loan_code' => $loanCode],
                'reason' => $validated['notes'] ?? 'Advance issued to associate',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('admin.advance.payment')
            ->with('status', 'Advance of ₹'.number_format($amount, 2)." recorded for {$associate->associate_code}.");
    }

    public function repayment(): View
    {
        $activeBalances = AssociateLoan::query()
            ->selectRaw('associate_id, SUM(balance_amount) as pending_balance')
            ->where('status', 'ACTIVE')
            ->groupBy('associate_id')
            ->pluck('pending_balance', 'associate_id');

        return view('admin.advance.repayment', [
            'kpis' => $this->getKpis(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
            'activeBalances' => $activeBalances,
            'recentRepayments' => AssociateAdvanceTransaction::query()
                ->with('associate.user')
                ->whereIn('type', ['REPAYMENT', 'PAYOUT_DEDUCTION'])
                ->latest('payment_date')
                ->latest('id')
                ->limit(25)
                ->get(),
        ]);
    }

    public function storeRepayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'payment_date' => ['required', 'date'],
            'payment_mode' => ['required', 'string', 'in:CASH,BANK_TRANSFER,UPI,CHEQUE,NEFT_IMPS'],
            'transaction_ref' => ['nullable', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $associate = Associate::query()->findOrFail($validated['associate_id']);
        $amount = round((float) $validated['amount'], 2);

        DB::transaction(function () use ($request, $associate, $validated, $amount): void {
            $remaining = $amount;
            $activeLoans = AssociateLoan::query()
                ->where('associate_id', $associate->id)
                ->where('status', 'ACTIVE')
                ->where('balance_amount', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $linkedLoanId = $activeLoans->first()?->id;

            foreach ($activeLoans as $loan) {
                if ($remaining <= 0) {
                    break;
                }
                $deduct = min($remaining, (float) $loan->balance_amount);
                $newBalance = round((float) $loan->balance_amount - $deduct, 2);
                $loan->update([
                    'balance_amount' => $newBalance,
                    'status' => $newBalance <= 0.01 ? 'CLOSED' : 'ACTIVE',
                ]);
                $remaining = round($remaining - $deduct, 2);
            }

            $tx = AssociateAdvanceTransaction::query()->create([
                'associate_id' => $associate->id,
                'associate_loan_id' => $linkedLoanId,
                'type' => 'REPAYMENT',
                'amount' => $amount,
                'payment_date' => $validated['payment_date'],
                'payment_mode' => $validated['payment_mode'],
                'transaction_ref' => $validated['transaction_ref'] ?? null,
                'notes' => $validated['notes'] ?? 'Advance repayment received',
                'created_by' => $request->user()->id,
            ]);

            AuditLog::query()->create([
                'actor_id' => $request->user()->id,
                'action' => 'ADVANCE_REPAYMENT_RECORDED',
                'entity_type' => AssociateAdvanceTransaction::class,
                'entity_id' => $tx->id,
                'after_state' => ['associate_code' => $associate->associate_code, 'amount' => $amount],
                'reason' => $validated['notes'] ?? 'Advance repayment received from associate',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return redirect()
            ->route('admin.advance.repayment')
            ->with('status', 'Repayment of ₹'.number_format($amount, 2)." recorded for {$associate->associate_code}.");
    }

    public function ledger(Request $request): View
    {
        $associateCode = trim($request->string('associate_id')->toString());
        $selectedAssociate = null;

        if ($associateCode !== '') {
            $selectedAssociate = Associate::query()
                ->with('user')
                ->where('associate_code', $associateCode)
                ->orWhere('id', is_numeric($associateCode) ? (int) $associateCode : 0)
                ->first();
        }

        $transactions = AssociateAdvanceTransaction::query()
            ->with(['associate.user', 'loan'])
            ->when($selectedAssociate !== null, fn ($q) => $q->where('associate_id', $selectedAssociate->id))
            ->when($selectedAssociate === null && $associateCode !== '', fn ($q) => $q->whereRaw('1 = 0'))
            ->orderBy('payment_date')
            ->orderBy('id')
            ->get();

        $running = 0.0;
        $ledgerRows = $transactions->map(function (AssociateAdvanceTransaction $tx) use (&$running): array {
            $isDebit = $tx->type === 'ADVANCE';
            $debit = $isDebit ? (float) $tx->amount : 0.0;
            $credit = $isDebit ? 0.0 : (float) $tx->amount;
            $running = round($running + $debit - $credit, 2);

            return [
                'tx' => $tx,
                'debit' => $debit,
                'credit' => $credit,
                'balance' => $running,
            ];
        });

        return view('admin.advance.ledger', [
            'kpis' => $this->getKpis(),
            'associates' => Associate::query()->with('user')->orderBy('associate_code')->get(),
            'associateCode' => $associateCode,
            'selectedAssociate' => $selectedAssociate,
            'ledgerRows' => $ledgerRows,
            'totalDebit' => $ledgerRows->sum('debit'),
            'totalCredit' => $ledgerRows->sum('credit'),
            'netBalance' => $running,
        ]);
    }

    /**
     * @return array{total_advance: float, total_repaid: float, pending_balance: float, active_accounts: int}
     */
    private function getKpis(): array
    {
        $totalAdvance = (float) AssociateAdvanceTransaction::query()->where('type', 'ADVANCE')->sum('amount');
        $totalRepaid = (float) AssociateAdvanceTransaction::query()->whereIn('type', ['REPAYMENT', 'PAYOUT_DEDUCTION'])->sum('amount');
        $pending = max(0.0, round($totalAdvance - $totalRepaid, 2));
        $activeAccounts = (int) AssociateLoan::query()->where('status', 'ACTIVE')->where('balance_amount', '>', 0)->distinct('associate_id')->count('associate_id');

        return [
            'total_advance' => round($totalAdvance, 2),
            'total_repaid' => round($totalRepaid, 2),
            'pending_balance' => $pending,
            'active_accounts' => $activeAccounts,
        ];
    }
}
