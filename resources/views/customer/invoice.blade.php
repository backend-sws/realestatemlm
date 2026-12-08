@extends('layouts.admin')

@section('title', 'Invoice INV-' . $booking->booking_number . ' — ' . config('app.name'))
@section('page-title', 'Booking Invoice: INV-' . $booking->booking_number)

@section('content')
    @php
        $netPrice = $booking->netPayablePrice();
        $paidTotal = (float) $booking->payments->sum('paid_amount');
        $balance = max(0.0, $netPrice - $paidTotal);
        $plot = $booking->plot;
        $project = $plot?->project;
    @endphp

    <div class="w-full max-w-4xl mx-auto space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a href="{{ route('customer.dashboard', ['tab' => 'bookings']) }}" class="btn-secondary btn-sm">
                ← Back to My Bookings
            </a>
            <div class="flex flex-wrap items-center gap-2">
                @if ($booking->registry_document_path)
                    <a href="{{ route('documents.registry', $booking) }}" class="btn-secondary btn-sm">
                        Download Registry Paper ↓
                    </a>
                @endif
                <button type="button" data-print-statement class="btn-primary btn-sm">
                    Print / Save PDF Invoice
                </button>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-300 bg-white p-4 sm:p-8 lg:p-10 shadow-sm space-y-6">
            {{-- Invoice Header --}}
            <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-200 pb-6">
                <div class="flex items-start gap-3">
                    @if (! empty($siteBrand['logo_url']))
                        <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" class="h-11 w-auto max-w-[140px] object-contain">
                    @endif
                    <div>
                        <div class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-900">
                            {{ $siteBrand['name'] ?? ($settings?->company_name ?? config('app.name')) }}
                        </div>
                        <h1 class="mt-1 text-2xl font-bold text-slate-900">Plot Booking Invoice &amp; Payment Statement</h1>
                        @if (! empty($siteBrand['phone']) || ! empty($siteBrand['email']))
                            <p class="mt-0.5 text-xs text-slate-600">
                                {{ $siteBrand['phone'] ?? '' }}
                                @if (! empty($siteBrand['phone']) && ! empty($siteBrand['email'])) &middot; @endif
                                {{ $siteBrand['email'] ?? '' }}
                            </p>
                        @endif
                        @if ($project?->rera_number)
                            <p class="mt-1 text-xs text-slate-600">Project RERA Registration: <strong class="font-mono">{{ $project->rera_number }}</strong></p>
                        @endif
                    </div>
                </div>

                <div class="text-left sm:text-right text-xs space-y-1">
                    <div><span class="text-slate-500">Invoice No:</span> <strong class="font-mono text-slate-900">INV-{{ $booking->booking_number }}</strong></div>
                    <div><span class="text-slate-500">Booking No:</span> <strong class="font-mono text-slate-900">{{ $booking->booking_number }}</strong></div>
                    <div><span class="text-slate-500">Booking Date:</span> <strong>{{ $booking->created_at?->format('d M Y') }}</strong></div>
                    <div><span class="text-slate-500">Status:</span> <strong class="text-emerald-800">{{ $booking->status?->label() }}</strong></div>
                </div>
            </div>

            {{-- Buyer & Plot Info --}}
            <div class="grid gap-6 sm:grid-cols-2 border-b border-slate-200 pb-6 text-xs">
                <div class="space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Billed To (Buyer)</div>
                    <div class="text-sm font-bold text-slate-900">{{ $booking->lead?->name ?? $customer->name }}</div>
                    <div class="text-slate-700">Mobile: <span class="font-mono">{{ $booking->lead?->mobile ?? $customer->mobile }}</span></div>
                    <div class="text-slate-700">Email: {{ $booking->lead?->email ?? $customer->email }}</div>
                    @if ($booking->lead?->city)
                        <div class="text-slate-700">City: {{ $booking->lead->city }}</div>
                    @endif
                </div>

                <div class="space-y-1">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Plot Specification</div>
                    <div class="text-sm font-bold text-slate-900">{{ $project?->name ?? 'Plotted Project' }} — Plot {{ $plot?->plot_number }}</div>
                    <div class="text-slate-700">Location: {{ $project?->location ?? '-' }}</div>
                    <div class="text-slate-700">
                        Area: <strong>{{ number_format((float) ($plot?->area ?? 0), 2) }} {{ $plot?->unit ?? 'sq.ft' }}</strong>
                        @if ($plot?->facing) &middot; Facing: <strong>{{ $plot->facing }}</strong> @endif
                        @if ($plot?->width_ft && $plot?->length_ft) &middot; {{ $plot->width_ft }}×{{ $plot->length_ft }} ft @endif
                    </div>
                    <div class="text-slate-700">Registry Status: <strong>{{ $booking->registry_status }}</strong></div>
                </div>
            </div>

            {{-- Valuation Breakdown --}}
            <div class="space-y-2 text-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Price Breakdown</div>
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Price Breakdown">
                    <table class="w-full border-collapse text-xs">
                        <tbody class="divide-y divide-slate-200">
                            <tr>
                                <td class="py-2 pr-3 text-slate-700">Agreed Plot Sale Price ({{ number_format((float) ($plot?->area ?? 0), 2) }} {{ $plot?->unit ?? 'sq.ft' }})</td>
                                <td class="py-2 text-right font-semibold text-slate-900 whitespace-nowrap">₹{{ number_format((float) $booking->agreed_price, 2) }}</td>
                            </tr>
                            <tr>
                                <td class="py-2 pr-3 text-slate-700">Approved Discount / Rebate</td>
                                <td class="py-2 text-right font-semibold text-rose-700 whitespace-nowrap">- ₹{{ number_format((float) $booking->discount_amount, 2) }}</td>
                            </tr>
                            <tr class="bg-slate-50">
                                <td class="py-2.5 px-2 font-bold text-slate-900">Net Purchase Consideration</td>
                                <td class="py-2.5 px-2 text-right text-sm font-bold text-slate-900 whitespace-nowrap">₹{{ number_format($netPrice, 2) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Installment Receipts --}}
            <div class="space-y-2 text-xs">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Payment Receipts Ledger</div>
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Payment Receipts Ledger">
                    <table class="min-w-full divide-y divide-slate-200 text-xs border border-slate-200">
                        <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Inst. #</th>
                                <th class="px-3 py-2">Receipt No.</th>
                                <th class="px-3 py-2">Date</th>
                                <th class="px-3 py-2">Mode &amp; Reference</th>
                                <th class="px-3 py-2 text-right">Amount Received</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($booking->payments as $payment)
                                <tr>
                                    <td class="px-3 py-2">{{ $payment->installment_no }}</td>
                                    <td class="px-3 py-2 font-mono">{{ $payment->receipt_number ?: 'RCPT-' . $payment->id }}</td>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $payment->paid_at?->format('d M Y') ?? '-' }}</td>
                                    <td class="px-3 py-2">{{ $payment->payment_mode }} {{ $payment->bank_reference ? '(' . $payment->bank_reference . ')' : '' }}</td>
                                    <td class="px-3 py-2 text-right font-semibold text-slate-900 whitespace-nowrap">₹{{ number_format((float) $payment->paid_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-3 py-3 text-center text-slate-500">No installment receipts recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-emerald-50/70 font-bold text-slate-900">
                            <tr>
                                <td colspan="4" class="px-3 py-2 text-right">Total Paid Received:</td>
                                <td class="px-3 py-2 text-right text-emerald-900 whitespace-nowrap">₹{{ number_format($paidTotal, 2) }}</td>
                            </tr>
                            <tr class="bg-amber-50/70">
                                <td colspan="4" class="px-3 py-2 text-right">Balance Remaining:</td>
                                <td class="px-3 py-2 text-right text-amber-900 whitespace-nowrap">₹{{ number_format($balance, 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>Computer-generated invoice from {{ $settings?->company_name ?? config('app.name') }}.</span>
                @if ($booking->seller?->user)
                    <span>Assigned Advisor: {{ $booking->seller->user->name }} ({{ $booking->seller->associate_code }})</span>
                @endif
            </div>
        </section>
    </div>
@endsection
