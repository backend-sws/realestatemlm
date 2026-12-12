<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AssociateLoan;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\DeductionRule;
use App\Models\PayoutBatch;
use App\Models\PayoutLine;
use App\Services\CommissionReversalService;
use App\Services\DeductionService;
use App\Services\PayoutBatchService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayoutController extends Controller
{
    public function __construct(
        private readonly PayoutBatchService $payoutService,
        private readonly DeductionService $deductionService,
        private readonly CommissionReversalService $reversalService,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = in_array($request->string('tab')->toString(), ['batches', 'deductions', 'reversals'], true)
            ? $request->string('tab')->toString()
            : 'batches';

        $batches = PayoutBatch::query()
            ->with(['creator', 'authorizer'])
            ->withCount('lines')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $selectedBatchId = $request->integer('batch_id') ?: null;
        $selectedBatch = $selectedBatchId !== null
            ? PayoutBatch::query()->with(['lines.associate.user', 'creator', 'authorizer'])->find($selectedBatchId)
            : $batches->first()?->load(['lines.associate.user', 'creator', 'authorizer']);

        $approvedPendingCount = CommissionLedger::query()
            ->whereNull('payout_batch_id')
            ->where('status', 'APPROVED')
            ->count();

        return view('admin.payouts.index', [
            'activeTab' => $activeTab,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
            'batches' => $batches,
            'selectedBatch' => $selectedBatch,
            'approvedPendingCount' => $approvedPendingCount,
            'deductionRules' => DeductionRule::query()->orderBy('rule_type')->orderBy('code')->get(),
            'loans' => AssociateLoan::query()->with('associate.user')->latest()->paginate(10, ['*'], 'loans_page')->withQueryString(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
            'reversibleBookings' => Booking::query()->with(['lead', 'plot', 'seller.user'])->whereHas('commissionLedgers')->latest()->limit(50)->get(),
        ]);
    }

    public function storeBatch(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->payoutService->createDraftBatch(
            $request->user(),
            $validated['period_start'],
            $validated['period_end'],
            $validated['notes'] ?? null,
        );

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'batches']);
    }

    public function authorizeBatch(Request $request, PayoutBatch $batch): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'min:3', 'max:255'],
        ]);

        $reason = trim((string) ($validated['reason'] ?? '')) ?: "Authorized payout batch {$batch->batch_code}";
        $result = $this->payoutService->authorizeBatch($request->user(), $batch, $reason);

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'batches', 'batch_id' => $batch->id]);
    }

    public function exportBatch(PayoutBatch $batch): StreamedResponse
    {
        $batch->load(['lines.associate.user', 'creator', 'authorizer']);
        $filename = 'payout-batch-'.$batch->batch_code.'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($batch): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'Batch Code',
                'Period Start',
                'Period End',
                'Batch Status',
                'Associate ID',
                'Associate Name',
                'PAN Provided',
                'Bank Name',
                'Account Number',
                'IFSC Code',
                'Direct Income (INR)',
                'Team Income (INR)',
                'Back / Reversal (INR)',
                'Total Income (INR)',
                'TDS Deduction (INR)',
                'Processing Fee (INR)',
                'Loan Deduction (INR)',
                'Net Payable (INR)',
                'Carry Forward (INR)',
                'Disbursement Status',
                'UTR / Reference',
                'Paid Date',
                'Remarks',
            ]);

            foreach ($batch->lines as $line) {
                $assoc = $line->associate;
                fputcsv($out, [
                    $batch->batch_code,
                    $batch->period_start?->format('Y-m-d') ?? '',
                    $batch->period_end?->format('Y-m-d') ?? '',
                    $batch->status->label(),
                    $assoc?->associate_code ?? '',
                    $assoc?->user?->name ?? '',
                    ! empty($assoc?->pan_encrypted) ? 'YES' : 'NO (20% TDS)',
                    $assoc?->bank_name ?? '',
                    $assoc?->bank_account_encrypted ?? '',
                    $assoc?->ifsc_code ?? '',
                    number_format((float) $line->direct_income, 2, '.', ''),
                    number_format((float) $line->team_income, 2, '.', ''),
                    number_format((float) $line->back_forward, 2, '.', ''),
                    number_format((float) $line->total_income, 2, '.', ''),
                    number_format((float) $line->tds_amount, 2, '.', ''),
                    number_format((float) $line->processing_charge, 2, '.', ''),
                    number_format((float) $line->loan_deduction, 2, '.', ''),
                    number_format((float) $line->payable_amount, 2, '.', ''),
                    number_format((float) $line->carry_forward, 2, '.', ''),
                    $line->paid_status,
                    $line->bank_reference ?? '',
                    $line->paid_at?->format('Y-m-d H:i') ?? '',
                    $line->remarks ?? '',
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function disburseLine(Request $request, PayoutLine $line): RedirectResponse
    {
        $validated = $request->validate([
            'paid_status' => ['required', 'string', 'in:PAID,FAILED,ON_HOLD'],
            'payment_mode' => ['nullable', 'string', 'max:32'],
            'bank_reference' => ['nullable', 'string', 'max:120'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->payoutService->recordDisbursement(
            $request->user(),
            $line,
            $validated['paid_status'],
            $validated['payment_mode'] ?? null,
            $validated['bank_reference'] ?? null,
            $validated['remarks'] ?? null,
        );

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'batches', 'batch_id' => $line->payout_batch_id]);
    }

    public function saveRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'rule_type' => ['required', 'string', 'in:TDS,PROCESSING,OTHER'],
            'rate_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'min_threshold_amount' => ['nullable', 'numeric', 'min:0'],
            'requires_pan' => ['nullable', 'boolean'],
            'higher_rate_without_pan' => ['nullable', 'numeric', 'min:0', 'max:50'],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->deductionService->saveRule($request->user(), $validated, $validated['reason']);

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'deductions']);
    }

    public function destroyRule(Request $request, DeductionRule $rule): RedirectResponse
    {
        $result = $this->deductionService->deleteRule($request->user(), $rule);

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'deductions']);
    }

    public function storeLoan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'principal_amount' => ['required', 'numeric', 'min:1'],
            'installment_amount' => ['required', 'numeric', 'min:1'],
            'consent_reference' => ['required', 'string', 'min:3', 'max:120'],
        ]);

        $result = $this->deductionService->recordLoan($request->user(), $validated);

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'deductions']);
    }

    public function reverseBooking(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'reversal_ratio' => ['nullable', 'numeric', 'min:0.01', 'max:1'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $booking = Booking::query()->findOrFail((int) $validated['booking_id']);

        $result = $this->reversalService->reverseForBooking(
            $request->user(),
            $booking,
            $validated['reason'],
            isset($validated['reversal_ratio']) ? (float) $validated['reversal_ratio'] : null,
        );

        return $this->respondWithResult($request, $result, 'admin.payouts.index', ['tab' => 'reversals']);
    }
}
