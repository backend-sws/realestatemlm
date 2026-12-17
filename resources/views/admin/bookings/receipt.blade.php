@extends('layouts.admin')

@section('title', ($payment ? 'Payment Receipt — ' . ($payment->receipt_number ?: 'Inst #' . $payment->installment_no) : 'Booking Receipt — ' . $booking->booking_number))
@section('page-title', $payment ? 'Official Payment Receipt' : 'Official Plot Booking Receipt')

@section('content')
    @php
        $terms = is_array($booking->payment_terms) ? $booking->payment_terms : [];
        $planName = $terms['plan_name'] ?? ($terms['notes'] ?? 'Standard Plan');
        $bookingAmt = (float) ($booking->token_amount ?? ($terms['booking_amount'] ?? 0));
        $totalPaid = $booking->totalPaidAmount();
        $netPayable = $booking->netPayablePrice();
        $grossAgreed = (float) $booking->agreed_price;

        $plcCharges = (float) ($terms['plc_charges'] ?? 0);
        $otherCharges = (float) ($terms['other_charges'] ?? 0);
        $plotArea = (float) ($booking->plot?->area ?? 0);
        $ratePerSqft = (float) ($terms['rate_per_sqft'] ?? ($plotArea > 0 ? round(($grossAgreed - $plcCharges - $otherCharges) / $plotArea, 2) : 0));
        $plotAmount = (float) ($terms['plot_amount'] ?? max(0.0, $grossAgreed - $plcCharges - $otherCharges));
        $discountAmount = (float) $booking->discount_amount;
        $discountType = $terms['discount_type'] ?? 'FLAT';
        $discountValue = (float) ($terms['discount_value'] ?? $discountAmount);
        $discountedPlotAmount = max(0.0, $plotAmount - $discountAmount);

        $isFullyPaid = $netPayable > 0 && $totalPaid >= ($netPayable - 0.01);
        $isFinalReceipt = $isFullyPaid && ($payment === null || request()->boolean('final'));
        $showDiscount = $discountAmount > 0 && $isFinalReceipt;

        $plcRateVal = (float) ($terms['plc_rate'] ?? 0);
        $isPercentagePlc = $plcRateVal > 0 && (
            $booking->plot?->plcCharge?->charge_type === 'PERCENTAGE'
            || ($discountAmount > 0 && abs($plcCharges - round($discountedPlotAmount * ($plcRateVal / 100), 2)) < 0.05)
        );
        $displayPlcCharges = (! $showDiscount && $isPercentagePlc)
            ? round($plotAmount * ($plcRateVal / 100), 2)
            : $plcCharges;
        $displayPayable = $showDiscount
            ? $netPayable
            : round($plotAmount + $displayPlcCharges + $otherCharges, 2);
        $balanceDue = max(0.0, $displayPayable - $totalPaid);

        $companyName = $settings?->company_name ?: config('app.name');
        $companyAddress = $settings?->office_address ?: '';
        $companyPhone = $settings?->support_phone ?: '';
        $companyEmail = $settings?->support_email ?: '';
        $logoUrl = $siteBrand['logo_url'] ?? null;
    @endphp

    <style>
        @page {
            size: A4 portrait;
            margin: 6mm 7mm;
        }
        @media print {
            html, body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            main {
                padding: 0 !important;
                margin: 0 !important;
            }
            .receipt-wrapper {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
            }
            .receipt-sheet {
                border: 1px solid #cbd5e1 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                page-break-inside: avoid !important;
                break-inside: avoid !important;
            }
            .receipt-body {
                padding: 12px 16px !important;
            }
        }
        .receipt-sheet table th::after,
        .receipt-sheet table th::before {
            display: none !important;
            content: none !important;
        }
    </style>

    <div class="receipt-wrapper space-y-3 max-w-5xl mx-auto">
        {{-- Top Action Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="btn-secondary btn-sm">
                ← Back to Booking Ledger
            </a>
            <div class="flex items-center gap-2">
                @if ($payment)
                    <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                        {{ $isFullyPaid ? 'Final Receipt (With Discount)' : 'Full Booking Receipt' }}
                    </a>
                @endif
                @if (! $booking->cancelled_at && auth()->user()->canAccess('module.bookings.edit'))
                    <a href="{{ route('admin.bookings.edit', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                        Edit Booking
                    </a>
                @endif
                @if (auth()->user()->canAccess('sub.bookings.receipt.export') || auth()->user()->canAccess('sub.bookings.receipt'))
                    <button type="button" onclick="window.print()" class="btn-primary btn-sm">
                        Download / Print Receipt (PDF)
                    </button>
                @endif
            </div>
        </div>

        {{-- Invoice / Receipt Sheet --}}
        <article class="receipt-sheet relative overflow-hidden rounded-xl border border-slate-300 bg-white shadow-sm">
            {{-- Top Accent Strip --}}
            <div class="h-1.5 w-full bg-gradient-to-r from-[#034F2F] via-[#0b6e44] to-[#EC7308] relative z-10"></div>

            {{-- Background Logo Watermark --}}
            @if (! empty($logoUrl))
                <div class="pointer-events-none select-none z-0" style="position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; overflow: hidden;" aria-hidden="true">
                    <img
                        src="{{ $logoUrl }}"
                        alt=""
                        onerror="this.parentElement.style.display='none'"
                        style="width: 280px; max-width: 55%; max-height: 55%; object-fit: contain; opacity: 0.06; filter: grayscale(100%);"
                    >
                </div>
            @else
                <div class="pointer-events-none select-none absolute inset-0 flex items-center justify-center z-0" aria-hidden="true">
                    <span class="font-display text-5xl font-black uppercase tracking-[0.2em] text-slate-900 opacity-[0.04] -rotate-24">
                        {{ $companyName }}
                    </span>
                </div>
            @endif

            <div class="receipt-body relative z-10 px-4 py-4 sm:px-5 sm:py-5 space-y-3.5">
                {{-- Compact Invoice Header (Minimal Left/Right Margin) --}}
                <div class="flex items-start justify-between gap-4 border-b border-slate-300 pb-3">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        @if (! empty($logoUrl))
                            <img
                                src="{{ $logoUrl }}"
                                alt="{{ $companyName }} Logo"
                                onerror="this.style.display='none'"
                                style="height: 48px; width: auto; max-width: 110px; object-fit: contain; flex-shrink: 0;"
                                class="rounded-md border border-slate-200 p-0.5 bg-white"
                            >
                        @endif
                        <div class="min-w-0 flex-1">
                            <h1 class="font-display text-lg font-extrabold text-[#034F2F] uppercase tracking-wide leading-tight">{{ $companyName }}</h1>
                            @if ($companyAddress !== '')
                                <p class="text-[11px] text-slate-600 leading-snug mt-0.5">{{ $companyAddress }}</p>
                            @endif
                            @if ($companyPhone !== '' || $companyEmail !== '')
                                <p class="text-[11px] text-slate-600 mt-0.5">
                                    @if ($companyPhone !== '')<span>Tel: {{ $companyPhone }}</span>@endif
                                    @if ($companyPhone !== '' && $companyEmail !== '')<span class="mx-1">|</span>@endif
                                    @if ($companyEmail !== '')<span>Email: {{ $companyEmail }}</span>@endif
                                </p>
                            @endif
                        </div>
                    </div>

                    <div class="text-right shrink-0 space-y-1">
                        <div class="inline-block rounded bg-[#034F2F] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-widest text-white">
                            @if ($isFinalReceipt)
                                Final Settlement Receipt (With Discount)
                            @elseif ($payment)
                                Official Payment Receipt
                            @else
                                Plot Booking Invoice / Receipt
                            @endif
                        </div>
                        <table class="ml-auto text-[11px] text-slate-700 border-collapse">
                            <tr>
                                <td class="pr-2.5 py-0 text-slate-500 font-medium">Booking No:</td>
                                <td class="py-0 font-mono font-bold text-slate-900">{{ $booking->booking_number }}</td>
                            </tr>
                            @if ($payment)
                                <tr>
                                    <td class="pr-2.5 py-0 text-slate-500 font-medium">Receipt No:</td>
                                    <td class="py-0 font-mono font-bold text-[#034F2F]">{{ $payment->receipt_number ?: 'RCPT-' . $payment->id }}</td>
                                </tr>
                                <tr>
                                    <td class="pr-2.5 py-0 text-slate-500 font-medium">Payment Date:</td>
                                    <td class="py-0 font-semibold">{{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') }}</td>
                                </tr>
                            @else
                                <tr>
                                    <td class="pr-2.5 py-0 text-slate-500 font-medium">Booking Date:</td>
                                    <td class="py-0 font-semibold">{{ ! empty($terms['booking_date']) ? \Illuminate\Support\Carbon::parse($terms['booking_date'])->format('d M Y') : $booking->created_at?->format('d M Y') }}</td>
                                </tr>
                            @endif
                            <tr>
                                <td class="pr-2.5 py-0 text-slate-500 font-medium">Status:</td>
                                <td class="py-0">
                                    <span class="inline-block rounded px-1.5 py-0 text-[10px] font-bold uppercase {{ $booking->cancelled_at ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-[#034F2F]' }}">
                                        {{ $booking->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>

                {{-- Single Payment Highlight Banner --}}
                @if ($payment)
                    <div class="rounded-lg border border-emerald-300 bg-emerald-50/80 px-3.5 py-2 flex items-center justify-between gap-4">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-800">Amount Received (Installment #{{ $payment->installment_no }})</div>
                            <div class="text-xl font-extrabold text-[#034F2F]">₹{{ number_format((float) $payment->paid_amount, 2) }}</div>
                        </div>
                        <div class="text-[11px] text-slate-700 space-y-0.5 text-right">
                            <div><strong>Mode:</strong> {{ str_replace('_', ' ', (string) $payment->payment_mode) }}</div>
                            <div><strong>Reference:</strong> <span class="font-mono">{{ $payment->bank_reference ?: '—' }}</span></div>
                        </div>
                    </div>
                @endif

                {{-- Left: Company & Property Details | Right: Customer Details (No Sponsor) --}}
                <div class="overflow-hidden rounded-lg border border-slate-300">
                    <table class="w-full text-[11px] border-collapse">
                        <thead>
                            <tr class="bg-slate-100/90 text-slate-700 border-b border-slate-300">
                                <th class="w-1/2 px-3 py-1.5 text-left font-bold uppercase tracking-wider border-r border-slate-300">Company &amp; Property Details</th>
                                <th class="w-1/2 px-3 py-1.5 text-left font-bold uppercase tracking-wider">Customer Details (Billed To)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="align-top">
                                <td class="px-3 py-2 border-r border-slate-300 space-y-0.5">
                                    <div class="font-bold text-[#034F2F] text-xs">{{ $companyName }}</div>
                                    <div><span class="text-slate-500">Project:</span> <span class="font-semibold text-slate-800">{{ $booking->plot?->project?->name ?? '—' }}</span></div>
                                    <div><span class="text-slate-500">Block / Sector:</span> <span class="font-semibold text-slate-800">{{ $booking->plot?->block?->name ?? ($booking->plot?->block_sector ?? '—') }}</span></div>
                                    <div>
                                        <span class="text-slate-500">Plot No &amp; Area:</span>
                                        <span class="font-bold text-[#034F2F]">{{ $booking->plot?->plot_number ?? '—' }}</span>
                                        <span class="text-slate-700">({{ number_format($plotArea, 2) }} {{ $booking->plot?->unit ?? 'SQ_FT' }})</span>
                                    </div>
                                    <div><span class="text-slate-500">Payment Plan:</span> <span class="font-semibold text-slate-800">{{ $planName }}</span></div>
                                    @if (! empty($terms['bank_name']))
                                        <div><span class="text-slate-500">Company Bank:</span> <span class="text-slate-800">{{ $terms['bank_name'] }}</span></div>
                                    @endif
                                </td>
                                <td class="px-3 py-2 space-y-0.5">
                                    <div class="text-xs font-bold text-[#001935]">{{ $booking->lead?->name ?? '—' }}</div>
                                    @if ($booking->lead?->lead_code)
                                        <div><span class="text-slate-500">Customer ID:</span> <span class="font-mono font-semibold text-slate-800">{{ $booking->lead->lead_code }}</span></div>
                                    @endif
                                    <div><span class="text-slate-500">Mobile:</span> <span class="font-semibold text-slate-800">{{ $booking->lead?->mobile ?? '—' }}</span></div>
                                    @if ($booking->lead?->email)
                                        <div><span class="text-slate-500">Email:</span> <span class="text-slate-800">{{ $booking->lead->email }}</span></div>
                                    @endif
                                    @if (! empty($terms['nominee_name']))
                                        <div><span class="text-slate-500">Nominee:</span> <span class="text-slate-800">{{ $terms['nominee_name'] }} {{ ! empty($terms['nominee_relationship']) ? '(' . $terms['nominee_relationship'] . ')' : '' }}</span></div>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {{-- Valuation & Charges Breakdown Table --}}
                <div>
                    <h2 class="text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Plot Valuation &amp; Account Summary</h2>
                    <div class="overflow-hidden rounded-lg border border-slate-300">
                        <table class="w-full text-[11px] border-collapse">
                            <thead>
                                <tr class="bg-slate-100/90 text-slate-700 border-b border-slate-300">
                                    <th class="px-2.5 py-1.5 text-left w-8 border-r border-slate-200">#</th>
                                    <th class="px-2.5 py-1.5 text-left border-r border-slate-200">Particulars</th>
                                    <th class="px-2.5 py-1.5 text-left border-r border-slate-200">Calculation / Basis</th>
                                    <th class="px-2.5 py-1.5 text-right w-32">Amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-slate-200">
                                    <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-500">1</td>
                                    <td class="px-2.5 py-1.5 border-r border-slate-200 font-semibold text-slate-800">Base Plot Price</td>
                                    <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-600">
                                        @if ($plotArea > 0 && $ratePerSqft > 0)
                                            {{ number_format($plotArea, 2) }} sqft × ₹{{ number_format($ratePerSqft, 2) }} / sqft
                                        @else
                                            Agreed Plot Value
                                        @endif
                                    </td>
                                    <td class="px-2.5 py-1.5 text-right font-semibold text-slate-900">₹{{ number_format($plotAmount, 2) }}</td>
                                </tr>

                                @if ($showDiscount)
                                    <tr class="border-b border-slate-200">
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-500">2</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 font-semibold text-rose-700">Less: Discount on Plot Price</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-600">
                                            {{ $discountType === 'PERCENTAGE' ? $discountValue . '% on Base Plot Price' : 'Flat Discount' }}
                                        </td>
                                        <td class="px-2.5 py-1.5 text-right font-semibold text-rose-700">- ₹{{ number_format($discountAmount, 2) }}</td>
                                    </tr>
                                    <tr class="border-b border-slate-200 bg-slate-50/60">
                                        <td class="px-2.5 py-1 border-r border-slate-200"></td>
                                        <td class="px-2.5 py-1 border-r border-slate-200 font-medium text-slate-700" colspan="2">Discounted Plot Value</td>
                                        <td class="px-2.5 py-1 text-right font-semibold text-slate-800">₹{{ number_format($discountedPlotAmount, 2) }}</td>
                                    </tr>
                                @endif

                                @if ($displayPlcCharges > 0)
                                    <tr class="border-b border-slate-200">
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-500">{{ $showDiscount ? 3 : 2 }}</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 font-semibold text-slate-800">Add: PLC Charges {{ ! empty($terms['plc_name']) ? '(' . $terms['plc_name'] . ')' : '' }}</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-600">
                                            {{ ! empty($terms['plc_rate']) ? 'Rate: ' . $terms['plc_rate'] : 'Preferential Location Charge' }}
                                        </td>
                                        <td class="px-2.5 py-1.5 text-right font-semibold text-slate-900">+ ₹{{ number_format($displayPlcCharges, 2) }}</td>
                                    </tr>
                                @endif

                                @if ($otherCharges > 0)
                                    <tr class="border-b border-slate-200">
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-500">—</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 font-semibold text-slate-800">Add: Other Charges</td>
                                        <td class="px-2.5 py-1.5 border-r border-slate-200 text-slate-600">Additional / Development Charges</td>
                                        <td class="px-2.5 py-1.5 text-right font-semibold text-slate-900">+ ₹{{ number_format($otherCharges, 2) }}</td>
                                    </tr>
                                @endif
                            </tbody>
                            <tfoot>
                                <tr class="border-b border-slate-300 bg-slate-100/90 font-bold text-slate-900">
                                    <td class="px-2.5 py-1.5 text-right" colspan="3">{{ $showDiscount ? 'Net Total Payable Amount (After Discount)' : 'Total Payable Amount (Full Price)' }}</td>
                                    <td class="px-2.5 py-1.5 text-right text-xs">₹{{ number_format($displayPayable, 2) }}</td>
                                </tr>
                                @if ($bookingAmt > 0)
                                    <tr class="border-b border-slate-200 text-amber-900 bg-amber-50/40">
                                        <td class="px-2.5 py-1 text-right font-medium" colspan="3">Agreed Booking Amount (Token Commitment)</td>
                                        <td class="px-2.5 py-1 text-right font-semibold">₹{{ number_format($bookingAmt, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="border-b border-slate-200 text-[#034F2F] bg-emerald-50/50 font-bold">
                                    <td class="px-2.5 py-1.5 text-right" colspan="3">Total Amount Received Till Date</td>
                                    <td class="px-2.5 py-1.5 text-right">₹{{ number_format($totalPaid, 2) }}</td>
                                </tr>
                                @if ($booking->cancelled_at && (float) $booking->refund_amount > 0)
                                    <tr class="border-b border-slate-200 text-rose-700 bg-rose-50/50 font-semibold">
                                        <td class="px-2.5 py-1.5 text-right" colspan="3">Refunded Amount (Cancelled)</td>
                                        <td class="px-2.5 py-1.5 text-right">₹{{ number_format((float) $booking->refund_amount, 2) }}</td>
                                    </tr>
                                @endif
                                <tr class="bg-[#034F2F]/5 font-bold text-[#001935]">
                                    <td class="px-2.5 py-1.5 text-right" colspan="3">Balance Due</td>
                                    <td class="px-2.5 py-1.5 text-right text-xs">₹{{ number_format($balanceDue, 2) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                {{-- Payment History Table --}}
                <div>
                    <h2 class="text-[10px] font-bold uppercase tracking-wider text-slate-600 mb-1">Payment Schedule / Transaction History</h2>
                    <div class="overflow-hidden rounded-lg border border-slate-300">
                        <table class="w-full text-left border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-slate-100/90 text-slate-700 border-b border-slate-300">
                                    <th class="border-r border-slate-200 px-2.5 py-1.5">Inst #</th>
                                    <th class="border-r border-slate-200 px-2.5 py-1.5">Receipt No</th>
                                    <th class="border-r border-slate-200 px-2.5 py-1.5">Payment Date</th>
                                    <th class="border-r border-slate-200 px-2.5 py-1.5">Mode</th>
                                    <th class="border-r border-slate-200 px-2.5 py-1.5">Reference / UTR</th>
                                    <th class="px-2.5 py-1.5 text-right">Amount Paid (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $receiptPayments = $booking->payments->where('verification_status', '!=', 'REJECTED');
                                @endphp
                                @forelse ($receiptPayments as $pmt)
                                    <tr class="border-b border-slate-200 {{ $payment && $payment->id === $pmt->id ? 'bg-emerald-50/80 font-semibold' : '' }}">
                                        <td class="border-r border-slate-200 px-2.5 py-1.5">#{{ $pmt->installment_no }}</td>
                                        <td class="border-r border-slate-200 px-2.5 py-1.5 font-mono">{{ $pmt->receipt_number ?: '—' }}</td>
                                        <td class="border-r border-slate-200 px-2.5 py-1.5">{{ $pmt->paid_at?->format('d M Y') ?? $pmt->created_at?->format('d M Y') }}</td>
                                        <td class="border-r border-slate-200 px-2.5 py-1.5">{{ str_replace('_', ' ', (string) $pmt->payment_mode) }}</td>
                                        <td class="border-r border-slate-200 px-2.5 py-1.5 font-mono text-slate-600">{{ $pmt->bank_reference ?: '—' }}</td>
                                        <td class="px-2.5 py-1.5 text-right font-bold text-[#034F2F]">₹{{ number_format((float) $pmt->paid_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-2.5 py-3 text-center text-slate-500">No payments recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($receiptPayments->isNotEmpty())
                                <tfoot>
                                    <tr class="bg-slate-100/90 font-bold text-slate-900">
                                        <td colspan="5" class="px-2.5 py-1.5 text-right border-r border-slate-200">Total Payments Received</td>
                                        <td class="px-2.5 py-1.5 text-right text-[#034F2F]">₹{{ number_format($totalPaid, 2) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>

                {{-- Compact Terms & Signatures (Stays on Page 1) --}}
                <div class="pt-3 border-t border-slate-300 grid grid-cols-2 gap-6 items-end text-[11px]">
                    <div class="space-y-4">
                        <div class="text-[10px] text-slate-500 leading-snug">
                            <strong class="text-slate-700 uppercase">Terms &amp; Declaration:</strong>
                            1. Receipt valid subject to realization of cheque / NEFT / RTGS / UPI.
                            2. Allotment governed by company booking terms.
                        </div>
                        <div class="pt-4">
                            <div class="w-44 border-t border-slate-400 pt-1 font-semibold text-slate-800">Customer Signature</div>
                        </div>
                    </div>

                    <div class="text-right space-y-6">
                        <div class="text-[11px] font-semibold text-slate-700">For {{ $companyName }}</div>
                        <div>
                            <div class="inline-block w-44 border-t border-slate-400 pt-1 font-bold text-slate-800 text-center">Authorized Signatory</div>
                        </div>
                    </div>
                </div>
            </div>
        </article>
    </div>
@endsection
