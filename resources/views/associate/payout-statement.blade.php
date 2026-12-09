@php
    use App\Enums\IncomeType;
    $companyName = $settings?->company_name ?? config('app.name');
    $periodStart = $batch?->period_start?->format('d-m-Y') ?? '—';
    $periodEnd = $batch?->period_end?->format('d-m-Y') ?? '—';
    $rankDisplay = ($associate->current_rank_level ?? 1) . ' (' . ($associate->current_rank_name ?? 'Associate') . ')';
    $totalBaseAmount = $entries->sum(fn ($e) => (float) $e->commission_base);
    $totalDirectEntry = $entries->where('income_type', IncomeType::Direct)->sum(fn ($e) => (float) $e->amount);
    $totalOrEntry = $entries->where('income_type', '!=', IncomeType::Direct)->sum(fn ($e) => (float) $e->amount);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associate Brokerage Statement - {{ $associate->associate_code }}</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #ffffff;
            color: #111827;
            margin: 0;
            padding: 24px 16px;
        }
        .statement-box {
            max-width: 960px;
            margin: 0 auto;
            border: 1.5px solid #111827;
            padding: 18px 20px 24px;
            background: #ffffff;
        }
        .brand-header {
            text-align: center;
            padding-bottom: 12px;
            border-bottom: 2px solid #111827;
        }
        .brand-header img {
            max-height: 74px;
            width: auto;
            margin: 0 auto 6px;
            display: block;
        }
        .brand-name {
            font-size: 22px;
            font-weight: 800;
            color: #034F2F;
            letter-spacing: 0.02em;
        }
        .statement-title {
            text-align: center;
            font-size: 14px;
            font-weight: 700;
            margin: 12px 0 14px;
        }
        table.meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
            font-size: 12px;
        }
        table.meta-table td {
            border: 1px solid #374151;
            padding: 6px 10px;
            text-align: center;
        }
        table.meta-table td.label {
            font-weight: 700;
            background: #f9fafb;
            width: 9%;
        }
        .section-heading {
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 0.04em;
            margin: 14px 0 10px;
            text-transform: uppercase;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 20px;
        }
        table.data-table th,
        table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 7px 8px;
            text-align: center;
        }
        table.data-table thead th {
            background-color: #d9f2d9;
            font-weight: 700;
            color: #111827;
        }
        table.data-table tfoot td {
            background-color: #d9f2d9;
            font-weight: 700;
        }
        table.summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-top: 8px;
        }
        table.summary-table th,
        table.summary-table td {
            border: 1px solid #cbd5e1;
            padding: 8px 10px;
            text-align: center;
        }
        table.summary-table thead th {
            background-color: #d9f2d9;
            font-weight: 700;
        }
        table.summary-table tbody td {
            background-color: #fef9c3;
            font-weight: 700;
        }
        .actions-bar {
            text-align: center;
            margin-top: 18px;
            display: flex;
            justify-content: center;
            gap: 10px;
        }
        .btn-print {
            padding: 7px 22px;
            font-size: 13px;
            font-weight: 700;
            background: #f1f5f9;
            border: 1px solid #94a3b8;
            border-radius: 4px;
            cursor: pointer;
            color: #111827;
        }
        .btn-print:hover {
            background: #e2e8f0;
        }
        .btn-back {
            padding: 7px 16px;
            font-size: 13px;
            font-weight: 600;
            background: #034F2F;
            border: 1px solid #034F2F;
            border-radius: 4px;
            color: #ffffff;
            text-decoration: none;
        }
        @media print {
            body {
                padding: 0;
            }
            .actions-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="statement-box">
        <div class="brand-header">
            @if ($settings?->logo_path)
                <img src="{{ route('brand.asset', ['type' => 'logo']) }}" alt="{{ $companyName }} Logo" style="max-height: 64px; max-width: 220px; width: auto; height: auto; object-fit: contain;">
            @else
                <div class="brand-name">{{ $companyName }}</div>
            @endif
        </div>

        <div class="statement-title">
            Associate Brokerage Statement From {{ $periodStart }} To {{ $periodEnd }}
        </div>

        <table class="meta-table">
            <tr>
                <td class="label">Name</td>
                <td>{{ $user->name }}</td>
                <td class="label">Code</td>
                <td>{{ $associate->associate_code }}</td>
                <td class="label">Rank</td>
                <td>{{ $rankDisplay }}</td>
            </tr>
        </table>

        <div class="section-heading">BUSINESS DETAILS</div>

        <table class="data-table">
            <thead>
                <tr>
                    <th>Sr. No.</th>
                    <th>Date</th>
                    <th>Customer Code</th>
                    <th>Name</th>
                    <th>Plot No.</th>
                    <th>Amount</th>
                    <th>Percent</th>
                    <th>Direct Allowance</th>
                    <th>OR Allowance</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($entries as $entry)
                    @php
                        $isDirect = $entry->income_type === IncomeType::Direct;
                        $directAmt = $isDirect ? (float) $entry->amount : 0.0;
                        $orAmt = $isDirect ? 0.0 : (float) $entry->amount;
                    @endphp
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $entry->booking?->booked_at?->format('d-m-Y H:i:s') ?? $entry->created_at?->format('d-m-Y H:i:s') }}</td>
                        <td>{{ $entry->booking?->booking_number ?? '—' }}</td>
                        <td>{{ strtoupper((string) ($entry->booking?->lead?->name ?? $entry->booking?->customer_name ?? '—')) }}</td>
                        <td>{{ $entry->booking?->plot?->plot_number ?? '—' }}</td>
                        <td>{{ number_format((float) $entry->commission_base, 0, '.', '') }}</td>
                        <td>{{ rtrim(rtrim(number_format((float) $entry->differential_rate, 2, '.', ''), '0'), '.') }}%</td>
                        <td>{{ number_format($directAmt, 0, '.', '') }}</td>
                        <td>{{ number_format($orAmt, 0, '.', '') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="color: #64748b; padding: 14px;">No individual commission entries linked to this payout batch.</td>
                    </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="5" style="text-align: right;">Total</td>
                    <td>{{ number_format($totalBaseAmount, 0, '.', '') }}</td>
                    <td></td>
                    <td>{{ number_format($totalDirectEntry, 0, '.', '') }}</td>
                    <td>{{ number_format($totalOrEntry, 0, '.', '') }}</td>
                </tr>
            </tfoot>
        </table>

        <table class="summary-table">
            <thead>
                <tr>
                    <th></th>
                    <th>Amount</th>
                    <th>Direct Allowance</th>
                    <th>OR Allowance</th>
                    <th>Total Allowance</th>
                    <th>TDS</th>
                    <th>Admin Charge</th>
                    <th>Payable Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Grand Total</td>
                    <td>{{ number_format($totalBaseAmount, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->direct_income, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->team_income, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->total_income, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->tds_amount, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->processing_charge + (float) $payoutLine->loan_deduction, 0, '.', '') }}</td>
                    <td>{{ number_format((float) $payoutLine->payable_amount, 0, '.', '') }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="actions-bar">
        <button type="button" class="btn-print" onclick="window.print()">PRINT</button>
        <a href="{{ route('associate.dashboard', ['tab' => 'income']) }}" class="btn-back">Back to Payout Report</a>
    </div>
</body>
</html>
