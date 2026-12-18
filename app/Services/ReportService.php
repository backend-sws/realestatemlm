<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\PayoutLine;
use Illuminate\Support\Collection;

class ReportService extends BaseService
{
    /**
     * Build operational & audit/compliance reports with optional date filters.
     *
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    public function generate(string $reportKey, ?string $fromDate = null, ?string $toDate = null): array
    {
        return match ($reportKey) {
            'sales' => $this->salesReport($fromDate, $toDate),
            'associate_directory' => $this->associateDirectoryReport(),
            'commission_detail' => $this->commissionDetailReport($fromDate, $toDate),
            'payout' => $this->payoutReport($fromDate, $toDate),
            'audit' => $this->auditReport($fromDate, $toDate),
            default => $this->salesReport($fromDate, $toDate),
        };
    }

    /**
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    private function salesReport(?string $fromDate, ?string $toDate): array
    {
        $bookings = Booking::query()
            ->with(['lead', 'plot.project', 'seller.user', 'brokerageReceipts', 'payments'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest()
            ->limit(250)
            ->get();

        return [
            'title' => 'Sales, Payments & Cleared Brokerage Report',
            'columns' => ['Booking No.', 'Customer', 'Project / Plot', 'Seller', 'Net Price (₹)', 'Paid (₹)', 'Cleared Brokerage (₹)', 'Registry', 'Status'],
            'rows' => $bookings->map(fn (Booking $b): array => [
                $b->booking_number,
                $b->lead?->name ?? '—',
                ($b->plot?->project?->project_code ?? '').' / '.($b->plot?->plot_number ?? ''),
                $b->seller?->associate_code ?? '—',
                number_format($b->netPayablePrice(), 2),
                number_format($b->totalPaidAmount(), 2),
                number_format($b->totalClearedBrokerage(), 2),
                $b->registry_status,
                $b->status->label(),
            ]),
        ];
    }

    /**
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    private function associateDirectoryReport(): array
    {
        $defaultRate = (float) (CompanySettings::current()->default_commission_rate ?? 5.0);
        $associates = Associate::query()->with('user')->orderBy('associate_code')->get();

        return [
            'title' => 'Direct Associate & Commission Rate Directory Report',
            'columns' => ['Associate ID', 'Name', 'Mobile', 'Commission Rate (%)', 'KYC Status', 'Account Status'],
            'rows' => $associates->map(fn (Associate $a): array => [
                $a->associate_code,
                $a->user?->name ?? '—',
                $a->user?->mobile ?? '—',
                number_format($a->effectiveCommissionRate($defaultRate), 2).'%',
                $a->kyc_status->label(),
                $a->status,
            ]),
        ];
    }

    /**
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    private function commissionDetailReport(?string $fromDate, ?string $toDate): array
    {
        $entries = CommissionLedger::query()
            ->with(['booking', 'associate.user'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest()
            ->limit(300)
            ->get();

        return [
            'title' => 'Detailed Direct Commission & Reversal Ledger Report',
            'columns' => ['Booking', 'Associate', 'Type', 'Rate (%)', 'Verified Payment Base (₹)', 'Amount (₹)', 'Status'],
            'rows' => $entries->map(fn (CommissionLedger $e): array => [
                $e->booking?->booking_number ?? '—',
                ($e->associate?->associate_code ?? '').' — '.($e->associate?->user?->name ?? ''),
                $e->income_type->label(),
                $e->rank_snapshot_rate.'%',
                number_format((float) $e->commission_base, 2),
                number_format((float) $e->amount, 2),
                $e->status->label(),
            ]),
        ];
    }

    /**
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    private function payoutReport(?string $fromDate, ?string $toDate): array
    {
        $lines = PayoutLine::query()
            ->with(['batch', 'associate.user'])
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest()
            ->limit(300)
            ->get();

        return [
            'title' => 'Payout Reconciliation Statement Report',
            'columns' => ['Batch', 'Associate', 'Direct Commission (₹)', 'Back/Rev (₹)', 'Total (₹)', 'TDS (₹)', 'Proc/Loan (₹)', 'Payable (₹)', 'Carry Fwd (₹)', 'Status / Ref'],
            'rows' => $lines->map(fn (PayoutLine $l): array => [
                $l->batch?->batch_code ?? '—',
                ($l->associate?->associate_code ?? '').' — '.($l->associate?->user?->name ?? ''),
                number_format((float) $l->direct_income, 2),
                number_format((float) $l->back_forward, 2),
                number_format((float) $l->total_income, 2),
                number_format((float) $l->tds_amount, 2),
                number_format((float) $l->processing_charge + (float) $l->loan_deduction, 2),
                number_format((float) $l->payable_amount, 2),
                number_format((float) $l->carry_forward, 2),
                trim($l->paid_status.' '.($l->bank_reference ?? '')),
            ]),
        ];
    }

    /**
     * @return array{title: string, columns: array<int, string>, rows: Collection<int, array<int, string>>}
     */
    private function auditReport(?string $fromDate, ?string $toDate): array
    {
        $logs = AuditLog::query()
            ->with('actor')
            ->when($fromDate, fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->latest('created_at')
            ->limit(250)
            ->get();

        return [
            'title' => 'Compliance & Governance Audit Trail Report',
            'columns' => ['Timestamp', 'Actor', 'Action', 'Entity', 'Entity ID', 'Reason'],
            'rows' => $logs->map(fn (AuditLog $log): array => [
                $log->created_at?->format('Y-m-d H:i:s') ?? '—',
                $log->actor?->name ?? 'System',
                $log->action,
                class_basename($log->entity_type),
                (string) $log->entity_id,
                $log->reason ?? '—',
            ]),
        ];
    }
}
