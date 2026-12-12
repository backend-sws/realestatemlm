<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\PayoutStatus;
use App\Exceptions\BusinessRuleException;
use App\Http\Controllers\Controller;
use App\Models\AssociateAdvanceTransaction;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Models\SalePayment;
use App\Services\PayoutBatchService;
use App\Traits\Auditable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AccountsController extends Controller
{
    use Auditable;

    public function __construct(
        private readonly PayoutBatchService $payoutBatchService,
    ) {}

    public function generateClosing(): View
    {
        $lastClosing = PayoutBatch::query()
            ->where('status', '!=', PayoutStatus::Cancelled->value)
            ->latest('period_end')
            ->first();

        $defaultFromDate = $lastClosing?->period_end
            ? $lastClosing->period_end->copy()->addDay()->format('Y-m-d')
            : now()->startOfMonth()->format('Y-m-d');

        $pendingDirect = (float) CommissionLedger::query()
            ->whereNull('payout_batch_id')
            ->where('status', CommissionStatus::Approved->value)
            ->where('income_type', IncomeType::Direct->value)
            ->sum('amount');

        $pendingLevel = (float) CommissionLedger::query()
            ->whereNull('payout_batch_id')
            ->where('status', CommissionStatus::Approved->value)
            ->where('income_type', IncomeType::Team->value)
            ->sum('amount');

        $eligibleAssociates = (int) CommissionLedger::query()
            ->whereNull('payout_batch_id')
            ->where('status', CommissionStatus::Approved->value)
            ->distinct('associate_id')
            ->count('associate_id');

        $recentClosings = PayoutBatch::query()
            ->with('creator')
            ->withCount('lines')
            ->latest()
            ->limit(15)
            ->get();

        $settings = CompanySettings::query()->latest('policy_version')->first();

        return view('admin.accounts.closing-generate', [
            'defaultFromDate' => $defaultFromDate,
            'defaultToDate' => now()->format('Y-m-d'),
            'pendingDirect' => $pendingDirect,
            'pendingLevel' => $pendingLevel,
            'eligibleAssociates' => $eligibleAssociates,
            'recentClosings' => $recentClosings,
            'livePayoutEnabled' => (bool) ($settings?->live_payout_enabled ?? false),
        ]);
    }

    public function storeClosing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after_or_equal:from_date'],
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        try {
            $result = $this->payoutBatchService->createDraftBatch(
                actor: $request->user(),
                periodStart: $validated['from_date'],
                periodEnd: $validated['to_date'],
                notes: $validated['notes'] ?? 'Closing generated via Accounts',
                filterByPeriodDates: true,
            );

            return redirect()
                ->route('admin.accounts.closing-generate')
                ->with('status', $result->message);
        } catch (BusinessRuleException $e) {
            return back()
                ->withInput()
                ->withErrors(['from_date' => $e->getMessage()]);
        }
    }

    public function reverseClosing(): View
    {
        $reversibleClosings = PayoutBatch::query()
            ->whereNotIn('status', [PayoutStatus::Cancelled->value, PayoutStatus::Paid->value])
            ->withCount('lines')
            ->latest()
            ->get();

        $reversedHistory = PayoutBatch::query()
            ->where('status', PayoutStatus::Cancelled->value)
            ->with('creator')
            ->latest()
            ->limit(15)
            ->get();

        return view('admin.accounts.closing-reverse', [
            'reversibleClosings' => $reversibleClosings,
            'reversedHistory' => $reversedHistory,
        ]);
    }

    public function destroyClosing(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'closing_batch_id' => ['required', 'exists:payout_batches,id'],
            'reason' => ['nullable', 'string', 'max:250'],
        ]);

        $batch = PayoutBatch::query()->findOrFail((int) $validated['closing_batch_id']);

        try {
            $result = $this->payoutBatchService->reverseBatch(
                actor: $request->user(),
                batch: $batch,
                reason: $validated['reason'] ?? null,
            );

            return redirect()
                ->route('admin.accounts.closing-reverse')
                ->with('status', $result->message);
        } catch (BusinessRuleException $e) {
            return back()
                ->withInput()
                ->withErrors(['closing_batch_id' => $e->getMessage()]);
        }
    }

    public function expenseHeads(): View
    {
        $heads = ExpenseHead::query()
            ->withCount('expenses')
            ->withSum('expenses', 'amount')
            ->orderBy('name')
            ->get();

        return view('admin.accounts.expense-heads', [
            'heads' => $heads,
        ]);
    }

    public function storeExpenseHead(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', 'unique:expense_heads,name'],
        ]);

        $head = ExpenseHead::query()->create([
            'name' => trim($validated['name']),
            'is_active' => true,
        ]);

        $this->recordAudit('EXPENSE_HEAD_CREATED', ExpenseHead::class, $head->id, after: ['name' => $head->name]);

        return redirect()
            ->route('admin.accounts.expense-heads')
            ->with('status', 'Expense head added successfully.');
    }

    public function updateExpenseHead(Request $request, ExpenseHead $expenseHead): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120', 'unique:expense_heads,name,'.$expenseHead->id],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $before = $expenseHead->only(['name', 'is_active']);
        $expenseHead->update([
            'name' => trim($validated['name']),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $expenseHead->is_active,
        ]);

        $this->recordAudit('EXPENSE_HEAD_UPDATED', ExpenseHead::class, $expenseHead->id, before: $before, after: $expenseHead->only(['name', 'is_active']));

        return redirect()
            ->route('admin.accounts.expense-heads')
            ->with('status', 'Expense head updated successfully.');
    }

    public function createExpense(): View
    {
        $heads = ExpenseHead::query()->where('is_active', true)->orderBy('name')->get();
        $recentExpenses = Expense::query()
            ->with(['head', 'creator'])
            ->latest('expense_date')
            ->latest('id')
            ->limit(15)
            ->get();

        return view('admin.accounts.expense-add', [
            'heads' => $heads,
            'recentExpenses' => $recentExpenses,
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'expense_date' => ['required', 'date'],
            'expense_head_id' => ['required', 'exists:expense_heads,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'remark' => ['nullable', 'string', 'max:500'],
            'payment_mode' => ['required', 'string', 'in:Cash,Bank Transfer,UPI,Cheque,Card'],
            'transaction_id' => ['nullable', 'string', 'max:120'],
        ]);

        $expense = Expense::query()->create([
            'expense_date' => $validated['expense_date'],
            'expense_head_id' => (int) $validated['expense_head_id'],
            'amount' => $validated['amount'],
            'remark' => $validated['remark'] ?? null,
            'payment_mode' => $validated['payment_mode'],
            'transaction_id' => $validated['transaction_id'] ?? null,
            'created_by' => $request->user()->id,
        ]);

        $this->recordAudit('EXPENSE_RECORDED', Expense::class, $expense->id, after: [
            'expense_head_id' => $expense->expense_head_id,
            'amount' => (float) $expense->amount,
            'payment_mode' => $expense->payment_mode,
        ], reason: $expense->remark);

        return redirect()
            ->route('admin.accounts.expenses.create')
            ->with('status', 'Expense recorded successfully.');
    }

    public function expenseReport(Request $request): View|StreamedResponse
    {
        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;
        $headId = $request->integer('expense_head_id') ?: null;

        $query = Expense::query()
            ->with(['head', 'creator'])
            ->latest('expense_date')
            ->latest('id');

        if ($fromDate !== null) {
            $query->whereDate('expense_date', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $query->whereDate('expense_date', '<=', $toDate);
        }
        if ($headId !== null) {
            $query->where('expense_head_id', $headId);
        }

        $expenses = $query->get();

        if ($request->string('export')->toString() === 'csv') {
            return $this->streamCsv(
                filename: 'expense-report-'.now()->format('Ymd-His').'.csv',
                headers: ['S.N.', 'Expense Date', 'Expense Head', 'Amount', 'Payment Mode', 'Transaction ID', 'Remark', 'Added By'],
                rows: $expenses->values()->map(fn (Expense $e, int $i): array => [
                    $i + 1,
                    $e->expense_date?->format('Y-m-d'),
                    $e->head?->name,
                    $e->amount,
                    $e->payment_mode,
                    $e->transaction_id ?? '',
                    $e->remark ?? '',
                    $e->creator?->name ?? '',
                ]),
            );
        }

        return view('admin.accounts.expense-report', [
            'expenses' => $expenses,
            'heads' => ExpenseHead::query()->orderBy('name')->get(),
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'headId' => $headId,
            'totalExpense' => (float) $expenses->sum('amount'),
        ]);
    }

    public function directIncomeReport(Request $request): View|StreamedResponse
    {
        return $this->renderIncomeReport($request, IncomeType::Direct, 'admin.accounts.direct-income-report', 'direct-income-report');
    }

    public function levelIncomeReport(Request $request): View|StreamedResponse
    {
        return $this->renderIncomeReport($request, IncomeType::Team, 'admin.accounts.level-income-report', 'level-income-report');
    }

    public function transactionReport(Request $request): View|StreamedResponse
    {
        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;
        $userIdFilter = trim($request->string('user_id')->toString());
        $typeFilter = trim($request->string('type_filter')->toString());

        $transactions = collect();

        SalePayment::query()
            ->with(['booking.seller.user', 'booking.lead', 'booking.plot'])
            ->when($fromDate, fn ($q) => $q->whereDate('paid_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('paid_at', '<=', $toDate))
            ->latest('paid_at')
            ->limit(250)
            ->get()
            ->each(function (SalePayment $payment) use ($transactions): void {
                $dt = $payment->paid_at ?? $payment->created_at;
                $transactions->push([
                    'sort_at' => $dt?->format('Y-m-d H:i:s') ?? '1970-01-01 00:00:00',
                    'date' => $dt?->format('Y-m-d'),
                    'category' => 'PAYMENT',
                    'ref' => $payment->receipt_number ?: ($payment->booking?->booking_number ?? 'PAY-'.$payment->id),
                    'user_code' => $payment->booking?->lead?->mobile ?? ($payment->booking?->seller?->associate_code ?? '—'),
                    'user_name' => $payment->booking?->lead?->name ?? 'Customer',
                    'type' => 'Booking Payment ('.($payment->installment_no > 0 ? 'Installment #'.$payment->installment_no : 'Token / Booking').')',
                    'direction' => 'CREDIT',
                    'amount' => (float) $payment->paid_amount,
                    'mode' => $payment->payment_mode ?? '—',
                    'txn_id' => $payment->bank_reference ?? '—',
                    'remark' => 'Plot '.($payment->booking?->plot?->plot_number ?? '—'),
                ]);
            });

        Expense::query()
            ->with(['head', 'creator'])
            ->when($fromDate, fn ($q) => $q->whereDate('expense_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('expense_date', '<=', $toDate))
            ->latest('expense_date')
            ->limit(250)
            ->get()
            ->each(function (Expense $expense) use ($transactions): void {
                $transactions->push([
                    'sort_at' => $expense->expense_date?->format('Y-m-d').' 12:00:00',
                    'date' => $expense->expense_date?->format('Y-m-d'),
                    'category' => 'EXPENSE',
                    'ref' => 'EXP-'.str_pad((string) $expense->id, 4, '0', STR_PAD_LEFT),
                    'user_code' => 'COMPANY',
                    'user_name' => $expense->creator?->name ?? 'Admin',
                    'type' => 'Expense ('.($expense->head?->name ?? 'General').')',
                    'direction' => 'DEBIT',
                    'amount' => (float) $expense->amount,
                    'mode' => $expense->payment_mode,
                    'txn_id' => $expense->transaction_id ?? '—',
                    'remark' => $expense->remark ?? '—',
                ]);
            });

        Booking::query()
            ->with(['lead', 'plot'])
            ->whereNotNull('cancelled_at')
            ->where('refund_amount', '>', 0)
            ->when($fromDate, fn ($q) => $q->whereDate('cancelled_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('cancelled_at', '<=', $toDate))
            ->latest('cancelled_at')
            ->limit(250)
            ->get()
            ->each(function (Booking $bk) use ($transactions): void {
                $dt = $bk->cancelled_at ?? $bk->updated_at;
                $transactions->push([
                    'sort_at' => $dt?->format('Y-m-d H:i:s') ?? '1970-01-01 00:00:00',
                    'date' => $dt?->format('Y-m-d'),
                    'category' => 'REFUND',
                    'ref' => $bk->booking_number,
                    'user_code' => $bk->lead?->mobile ?? 'CUSTOMER',
                    'user_name' => $bk->lead?->name ?? 'Customer',
                    'type' => 'Booking Refund',
                    'direction' => 'DEBIT',
                    'amount' => (float) $bk->refund_amount,
                    'mode' => 'REFUND',
                    'txn_id' => $bk->booking_number,
                    'remark' => 'Cancelled/Refunded Plot '.($bk->plot?->plot_number ?? '—'),
                ]);
            });

        AssociateAdvanceTransaction::query()
            ->with(['associate.user'])
            ->when($fromDate, fn ($q) => $q->whereDate('payment_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('payment_date', '<=', $toDate))
            ->latest('payment_date')
            ->limit(250)
            ->get()
            ->each(function (AssociateAdvanceTransaction $adv) use ($transactions): void {
                $isAdvance = $adv->type === 'ADVANCE';
                $transactions->push([
                    'sort_at' => $adv->payment_date?->format('Y-m-d').' 12:00:00',
                    'date' => $adv->payment_date?->format('Y-m-d'),
                    'category' => 'ADVANCE',
                    'ref' => 'ADV-'.str_pad((string) $adv->id, 4, '0', STR_PAD_LEFT),
                    'user_code' => $adv->associate?->associate_code ?? '—',
                    'user_name' => $adv->associate?->user?->name ?? 'Associate',
                    'type' => $isAdvance ? 'Advance Payment' : 'Advance Repayment',
                    'direction' => $isAdvance ? 'DEBIT' : 'CREDIT',
                    'amount' => (float) $adv->amount,
                    'mode' => $adv->payment_mode,
                    'txn_id' => $adv->transaction_ref ?? '—',
                    'remark' => $adv->notes ?? '—',
                ]);
            });

        PayoutLine::query()
            ->with(['associate.user', 'batch'])
            ->where('paid_status', 'PAID')
            ->when($fromDate, fn ($q) => $q->whereDate('paid_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('paid_at', '<=', $toDate))
            ->latest('paid_at')
            ->limit(250)
            ->get()
            ->each(function (PayoutLine $line) use ($transactions): void {
                $dt = $line->paid_at ?? $line->updated_at;
                $transactions->push([
                    'sort_at' => $dt?->format('Y-m-d H:i:s') ?? '1970-01-01 00:00:00',
                    'date' => $dt?->format('Y-m-d'),
                    'category' => 'PAYOUT',
                    'ref' => $line->batch?->batch_code ?? 'PAYOUT-'.$line->id,
                    'user_code' => $line->associate?->associate_code ?? '—',
                    'user_name' => $line->associate?->user?->name ?? 'Associate',
                    'type' => 'Associate Commission Payout',
                    'direction' => 'DEBIT',
                    'amount' => (float) $line->payable_amount,
                    'mode' => 'Bank Transfer',
                    'txn_id' => $line->bank_reference ?? '—',
                    'remark' => $line->remarks ?? 'Closing payout disbursed',
                ]);
            });

        CommissionLedger::query()
            ->with(['associate.user', 'booking.plot'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest()
            ->limit(250)
            ->get()
            ->each(function (CommissionLedger $entry) use ($transactions): void {
                $amt = (float) $entry->amount;
                $isRev = $amt < 0 || $entry->income_type === IncomeType::Reversal;
                $transactions->push([
                    'sort_at' => $entry->created_at?->format('Y-m-d H:i:s') ?? '1970-01-01 00:00:00',
                    'date' => $entry->created_at?->format('Y-m-d'),
                    'category' => 'COMMISSION',
                    'ref' => $entry->booking?->booking_number ?? 'COMM-'.$entry->id,
                    'user_code' => $entry->associate?->associate_code ?? '—',
                    'user_name' => $entry->associate?->user?->name ?? 'Associate',
                    'type' => ($isRev ? 'Commission Reversed' : 'Commission '.$entry->income_type->label()).' ('.$entry->status->label().')',
                    'direction' => $isRev ? 'REVERSAL' : 'COMMISSION',
                    'amount' => abs($amt),
                    'mode' => number_format((float) $entry->differential_rate, 2).'%',
                    'txn_id' => $entry->booking?->plot?->plot_number ?? '—',
                    'remark' => 'Base ₹'.number_format((float) $entry->commission_base, 2).' | '.$entry->rank_name,
                ]);
            });

        if ($typeFilter !== '') {
            $transactions = $transactions->where('category', strtoupper($typeFilter));
        }

        if ($userIdFilter !== '') {
            $needle = strtolower($userIdFilter);
            $transactions = $transactions->filter(function (array $row) use ($needle): bool {
                return str_contains(strtolower((string) $row['user_code']), $needle)
                    || str_contains(strtolower((string) $row['user_name']), $needle)
                    || str_contains(strtolower((string) $row['ref']), $needle);
            });
        }

        // Compute chronological running company cash balance, then display newest first
        $runningBalance = 0.0;
        $transactions = $transactions
            ->sortBy('sort_at')
            ->values()
            ->map(function (array $row) use (&$runningBalance): array {
                if ($row['direction'] === 'CREDIT') {
                    $runningBalance += (float) $row['amount'];
                } elseif ($row['direction'] === 'DEBIT') {
                    $runningBalance -= (float) $row['amount'];
                }
                $row['running_balance'] = round($runningBalance, 2);

                return $row;
            })
            ->sortByDesc('sort_at')
            ->values();

        if ($request->string('export')->toString() === 'csv') {
            return $this->streamCsv(
                filename: 'transaction-report-'.now()->format('Ymd-His').'.csv',
                headers: ['S.N.', 'Date', 'Reference', 'User / ID', 'Name', 'Type', 'Dr/Cr', 'Amount', 'Running Balance', 'Mode', 'Transaction ID', 'Remark'],
                rows: $transactions->map(fn (array $row, int $i): array => [
                    $i + 1,
                    $row['date'],
                    $row['ref'],
                    $row['user_code'],
                    $row['user_name'],
                    $row['type'],
                    $row['direction'],
                    $row['amount'],
                    $row['running_balance'],
                    $row['mode'],
                    $row['txn_id'],
                    $row['remark'],
                ]),
            );
        }

        $totalCredit = (float) $transactions->where('direction', 'CREDIT')->sum('amount');
        $totalDebit = (float) $transactions->where('direction', 'DEBIT')->sum('amount');
        $netBalance = round($totalCredit - $totalDebit, 2);
        $pendingCommissionLiability = (float) CommissionLedger::query()
            ->whereIn('status', ['PENDING', 'ELIGIBLE', 'ON_HOLD', 'APPROVED'])
            ->sum('amount');

        return view('admin.accounts.transaction-report', [
            'transactions' => $transactions,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'userIdFilter' => $userIdFilter,
            'typeFilter' => $typeFilter,
            'totalCredit' => $totalCredit,
            'totalDebit' => $totalDebit,
            'netBalance' => $netBalance,
            'pendingCommissionLiability' => round($pendingCommissionLiability, 2),
        ]);
    }

    public function businessReport(Request $request): View|StreamedResponse
    {
        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;
        $bookingIdFilter = trim($request->string('booking_id')->toString());
        $customerIdFilter = trim($request->string('customer_id')->toString());
        $businessType = trim($request->string('business_type')->toString());
        $associateIdFilter = trim($request->string('associate_id')->toString());

        $query = SalePayment::query()
            ->with(['booking.lead', 'booking.plot.project', 'booking.seller.user'])
            ->where('paid_amount', '>', 0)
            ->whereHas('booking', fn ($q) => $q->whereNull('cancelled_at'))
            ->latest('paid_at')
            ->latest('id');

        if ($fromDate !== null) {
            $query->whereDate('paid_at', '>=', $fromDate);
        }
        if ($toDate !== null) {
            $query->whereDate('paid_at', '<=', $toDate);
        }
        if ($businessType === 'TOKEN') {
            $query->where(fn ($q) => $q->whereNull('installment_no')->orWhere('installment_no', '<=', 0));
        } elseif ($businessType === 'INSTALLMENT') {
            $query->where('installment_no', '>', 0);
        }
        if ($bookingIdFilter !== '') {
            $query->whereHas('booking', fn ($q) => $q->where('booking_number', 'like', '%'.$bookingIdFilter.'%'));
        }
        if ($customerIdFilter !== '') {
            $query->whereHas('booking.lead', function ($q) use ($customerIdFilter): void {
                $q->where('customer_code', 'like', '%'.$customerIdFilter.'%')
                    ->orWhere('name', 'like', '%'.$customerIdFilter.'%');
            });
        }
        if ($associateIdFilter !== '') {
            $query->whereHas('booking.seller', function ($q) use ($associateIdFilter): void {
                $q->where('associate_code', 'like', '%'.$associateIdFilter.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$associateIdFilter.'%'));
            });
        }

        $payments = $query->get();

        if ($request->string('export')->toString() === 'csv') {
            return $this->streamCsv(
                filename: 'business-report-'.now()->format('Ymd-His').'.csv',
                headers: ['S.N.', 'Payment Date', 'Booking ID', 'Customer ID', 'Customer Name', 'Associate ID', 'Associate Name', 'Project', 'Plot No.', 'Business Type', 'Paid Amount', 'Mode', 'Reference'],
                rows: $payments->values()->map(fn (SalePayment $p, int $i): array => [
                    $i + 1,
                    $p->paid_at?->format('Y-m-d'),
                    $p->booking?->booking_number,
                    $p->booking?->lead?->customer_code ?? '—',
                    $p->booking?->lead?->name ?? '—',
                    $p->booking?->seller?->associate_code ?? '—',
                    $p->booking?->seller?->user?->name ?? '—',
                    $p->booking?->plot?->project?->name ?? '—',
                    $p->booking?->plot?->plot_number ?? '—',
                    $p->installment_no > 0 ? 'INSTALLMENT' : 'TOKEN',
                    $p->paid_amount,
                    $p->payment_mode ?? '—',
                    $p->bank_reference ?? '—',
                ]),
            );
        }

        return view('admin.accounts.business-report', [
            'payments' => $payments,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'bookingIdFilter' => $bookingIdFilter,
            'customerIdFilter' => $customerIdFilter,
            'businessType' => $businessType,
            'associateIdFilter' => $associateIdFilter,
            'totalBusiness' => (float) $payments->sum('paid_amount'),
        ]);
    }

    private function renderIncomeReport(Request $request, IncomeType $incomeType, string $viewName, string $exportPrefix): View|StreamedResponse
    {
        $closingId = $request->integer('closing_id') ?: null;
        $associateCode = trim($request->string('associate_id')->toString());

        $closings = PayoutBatch::query()
            ->where('status', '!=', PayoutStatus::Cancelled->value)
            ->latest()
            ->get();

        $query = CommissionLedger::query()
            ->with(['associate.user', 'booking.plot.project', 'booking.seller.user', 'payoutBatch'])
            ->where('income_type', $incomeType->value)
            ->where('status', '!=', CommissionStatus::Reversed->value)
            ->latest('id');

        if ($closingId !== null) {
            $query->where('payout_batch_id', $closingId);
        }
        if ($associateCode !== '') {
            $query->whereHas('associate', function ($q) use ($associateCode): void {
                $q->where('associate_code', 'like', '%'.$associateCode.'%')
                    ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', '%'.$associateCode.'%'));
            });
        }

        $entries = $query->get();

        if ($request->string('export')->toString() === 'csv') {
            return $this->streamCsv(
                filename: $exportPrefix.'-'.now()->format('Ymd-His').'.csv',
                headers: ['S.N.', 'Closing Period', 'Associate ID', 'Associate Name', 'Booking ID', 'Plot No.', 'Level / Rate %', 'Amount', 'Status', 'Date'],
                rows: $entries->values()->map(fn (CommissionLedger $c, int $i): array => [
                    $i + 1,
                    $c->payoutBatch?->batch_code ?? 'Unclosed',
                    $c->associate?->associate_code ?? '—',
                    $c->associate?->user?->name ?? '—',
                    $c->booking?->booking_number ?? '—',
                    $c->booking?->plot?->plot_number ?? '—',
                    $c->differential_rate.'%',
                    $c->amount,
                    $c->status->value,
                    $c->created_at?->format('Y-m-d'),
                ]),
            );
        }

        return view($viewName, [
            'entries' => $entries,
            'closings' => $closings,
            'closingId' => $closingId,
            'associateCode' => $associateCode,
            'totalIncome' => (float) $entries->sum('amount'),
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  Collection<int, array<int, mixed>>  $rows
     */
    private function streamCsv(string $filename, array $headers, Collection $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }
            fputcsv($handle, $headers);
            foreach ($rows as $row) {
                fputcsv($handle, $row);
            }
            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
