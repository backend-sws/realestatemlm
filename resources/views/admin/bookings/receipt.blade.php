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
        $balanceDue = max(0.0, $netPayable - $totalPaid);
        $companyName = $settings?->company_name ?: config('app.name');
        $companyAddress = $settings?->office_address ?: '';
        $companyPhone = $settings?->contact_phone ?: '';
        $companyEmail = $settings?->contact_email ?: '';
    @endphp

    <div class="space-y-4 max-w-4xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="btn-secondary btn-sm">
                ← Back to Booking Ledger
            </a>
            <div class="flex items-center gap-2">
                @if ($payment)
                    <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                        Full Booking Receipt
                    </a>
                @endif
                <button type="button" onclick="window.print()" class="btn-primary btn-sm">
                    Print Receipt
                </button>
            </div>
        </div>

        <article class="rounded-2xl border border-slate-300 bg-white p-6 sm:p-8 shadow-sm space-y-6 print:border-0 print:shadow-none print:p-0">
            {{-- Header --}}
            <div class="flex flex-wrap items-start justify-between gap-4 border-b-2 border-[#034F2F] pb-5">
                <div class="flex items-center gap-3.5">
                    @if (! empty($siteBrand['logo_url']))
                        <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $companyName }} Logo" class="h-14 w-14 rounded-xl object-contain border border-slate-200 p-1 bg-white">
                    @endif
                    <div>
                        <h1 class="font-display text-xl font-bold text-[#034F2F] uppercase tracking-wide">{{ $companyName }}</h1>
                        @if ($companyAddress !== '')
                            <p class="text-xs text-slate-600 whitespace-pre-line mt-0.5">{{ $companyAddress }}</p>
                        @endif
                        @if ($companyPhone !== '' || $companyEmail !== '')
                            <p class="text-[11px] text-slate-500 mt-0.5">
                                {{ $companyPhone }} @if ($companyPhone && $companyEmail) &middot; @endif {{ $companyEmail }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="text-right">
                    <span class="inline-block rounded-lg bg-[#eaf7f0] border border-emerald-200 px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#034F2F]">
                        {{ $payment ? 'Payment / Installment Receipt' : 'Plot Booking Receipt' }}
                    </span>
                    <div class="mt-2 text-xs text-slate-600">
                        <div><strong>Booking ID:</strong> <span class="font-mono font-bold text-slate-900">{{ $booking->booking_number }}</span></div>
                        @if ($payment)
                            <div><strong>Receipt No:</strong> <span class="font-mono font-bold text-[#034F2F]">{{ $payment->receipt_number ?: 'RCPT-' . $payment->id }}</span></div>
                            <div><strong>Payment Date:</strong> {{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') }}</div>
                        @else
                            <div><strong>Booking Date:</strong> {{ $terms['booking_date'] ?? $booking->created_at?->format('d M Y') }}</div>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Highlight Banner if Single Payment Receipt --}}
            @if ($payment)
                <div class="rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-4 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Amount Received (Installment #{{ $payment->installment_no }})</div>
                        <div class="text-2xl font-bold text-[#034F2F] mt-0.5">₹{{ number_format((float) $payment->paid_amount, 2) }}</div>
                    </div>
                    <div class="text-xs text-slate-700 space-y-0.5 text-right">
                        <div><strong>Mode:</strong> {{ str_replace('_', ' ', (string) $payment->payment_mode) }}</div>
                        <div><strong>Reference / Txn ID:</strong> <span class="font-mono">{{ $payment->bank_reference ?: '—' }}</span></div>
                        <div><strong>Status:</strong> {{ $payment->verified_by ? 'Verified' : 'Recorded' }}</div>
                    </div>
                </div>
            @endif

            {{-- Customer, Sponsor & Plot Details --}}
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-1.5 text-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Customer &amp; Advisor Details</div>
                    <div><strong>Customer Name:</strong> {{ $booking->lead?->name ?? '—' }}</div>
                    <div><strong>Mobile:</strong> {{ $booking->lead?->mobile ?? '—' }}</div>
                    @if ($booking->lead?->email)
                        <div><strong>Email:</strong> {{ $booking->lead->email }}</div>
                    @endif
                    @if (! empty($terms['nominee_name']))
                        <div><strong>Nominee:</strong> {{ $terms['nominee_name'] }} {{ ! empty($terms['nominee_relationship']) ? '(' . $terms['nominee_relationship'] . ')' : '' }}</div>
                    @endif
                    <div class="pt-1 border-t border-slate-200">
                        <strong>Associate / Sponsor:</strong> {{ $booking->seller?->associate_code ?? '—' }} — {{ $booking->seller?->user?->name ?? '—' }}
                    </div>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-1.5 text-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Project &amp; Plot Details</div>
                    <div><strong>Project:</strong> {{ $booking->plot?->project?->name ?? '—' }}</div>
                    <div><strong>Block / Sector:</strong> {{ $booking->plot?->block?->name ?? ($booking->plot?->block_sector ?? '—') }}</div>
                    <div><strong>Plot Number:</strong> <span class="font-bold text-[#034F2F]">{{ $booking->plot?->plot_number ?? '—' }}</span> ({{ number_format((float) ($booking->plot?->area ?? 0), 2) }} {{ $booking->plot?->unit ?? 'sq.ft' }})</div>
                    <div><strong>Payment Plan:</strong> {{ $planName }}</div>
                    <div><strong>Booking Status:</strong> {{ $booking->status->label() }}</div>
                </div>
            </div>

            {{-- Financial Summary --}}
            <div class="grid gap-3 grid-cols-2 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-200 p-3">
                    <div class="text-[10px] font-bold uppercase text-slate-500">Net Plot Price</div>
                    <div class="mt-1 text-sm font-bold text-slate-900">₹{{ number_format($netPayable, 2) }}</div>
                    @if ((float) $booking->discount_amount > 0)
                        <div class="text-[10px] text-emerald-700">Gross ₹{{ number_format((float) $booking->agreed_price, 2) }} − Disc ₹{{ number_format((float) $booking->discount_amount, 2) }}</div>
                    @endif
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3">
                    <div class="text-[10px] font-bold uppercase text-amber-800">Booking Amount (Token)</div>
                    <div class="mt-1 text-sm font-bold text-amber-900">₹{{ number_format($bookingAmt, 2) }}</div>
                </div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-3">
                    <div class="text-[10px] font-bold uppercase text-emerald-800">Total Paid Till Date</div>
                    <div class="mt-1 text-sm font-bold text-[#034F2F]">₹{{ number_format($totalPaid, 2) }}</div>
                </div>
                <div class="rounded-xl border border-sky-200 bg-sky-50/60 p-3">
                    <div class="text-[10px] font-bold uppercase text-sky-800">Balance Due</div>
                    <div class="mt-1 text-sm font-bold text-sky-900">₹{{ number_format($balanceDue, 2) }}</div>
                </div>
            </div>

            {{-- Payment History Table --}}
            <div>
                <h2 class="text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Payment Schedule / Transactions</h2>
                <table class="w-full text-left border-collapse border border-slate-200 text-xs">
                    <thead>
                        <tr class="bg-slate-100 text-slate-700">
                            <th class="border border-slate-200 px-3 py-2">Inst #</th>
                            <th class="border border-slate-200 px-3 py-2">Receipt No</th>
                            <th class="border border-slate-200 px-3 py-2">Date</th>
                            <th class="border border-slate-200 px-3 py-2">Mode / Ref</th>
                            <th class="border border-slate-200 px-3 py-2 text-right">Amount Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($booking->payments as $pmt)
                            <tr class="{{ $payment && $payment->id === $pmt->id ? 'bg-emerald-50 font-semibold' : '' }}">
                                <td class="border border-slate-200 px-3 py-2">#{{ $pmt->installment_no }}</td>
                                <td class="border border-slate-200 px-3 py-2 font-mono">{{ $pmt->receipt_number ?: '—' }}</td>
                                <td class="border border-slate-200 px-3 py-2">{{ $pmt->paid_at?->format('d M Y') ?? $pmt->created_at?->format('d M Y') }}</td>
                                <td class="border border-slate-200 px-3 py-2">{{ str_replace('_', ' ', (string) $pmt->payment_mode) }} {{ $pmt->bank_reference ? '(' . $pmt->bank_reference . ')' : '' }}</td>
                                <td class="border border-slate-200 px-3 py-2 text-right font-bold text-[#034F2F]">₹{{ number_format((float) $pmt->paid_amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="border border-slate-200 px-3 py-4 text-center text-slate-500">No payment recorded yet (Booking Token Commitment: ₹{{ number_format($bookingAmt, 2) }}).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Footer Signatures --}}
            <div class="pt-8 flex items-end justify-between text-xs text-slate-600 border-t border-slate-200">
                <div>
                    <div class="font-semibold text-slate-800">Customer Signature</div>
                    <div class="text-[10px] text-slate-400 mt-1">Subject to realization of cheque / bank transfer</div>
                </div>
                <div class="text-right">
                    <div class="font-semibold text-slate-800">Authorized Signatory</div>
                    <div class="text-[10px] text-slate-400 mt-1">{{ $companyName }}</div>
                </div>
            </div>
        </article>
    </div>
@endsection
