@extends('layouts.admin')

@section('title', 'Booking Ledger — Booking')
@section('page-title', 'Booking — Booking Ledger')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        {{-- Search Criteria --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Criteria</h2>
            </div>

            <form method="GET" action="{{ route('admin.bookings.ledger') }}" class="p-5 space-y-4">
                <div class="grid gap-4 md:grid-cols-2 items-end">
                    <div>
                        <label for="ledger-booking-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Id :</label>
                        <input
                            id="ledger-booking-id"
                            type="text"
                            name="booking_id"
                            list="ledger-bookings-list"
                            value="{{ $bookingId }}"
                            placeholder="Enter Booking No (e.g. BK-...)"
                            class="form-control"
                        >
                        <datalist id="ledger-bookings-list">
                            @foreach ($recentBookings as $bk)
                                <option value="{{ $bk->booking_number }}">{{ $bk->booking_number }} — {{ $bk->lead?->name }} ({{ $bk->plot?->plot_number }})</option>
                            @endforeach
                        </datalist>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary">Search</button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Booking Ledger Details --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">
                    Booking Ledger {{ $booking ? '— ' . $booking->booking_number : '' }}
                </h3>
                @if ($booking)
                    <div class="flex items-center gap-2">
                        <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="btn-primary btn-sm">
                            Print Booking Receipt
                        </a>
                        <span class="rounded-full bg-[#eaf7f0] px-3 py-1 text-xs font-bold text-[#034F2F]">
                            {{ $booking->status->label() }}
                        </span>
                    </div>
                @endif
            </div>

            @if ($booking)
                <div class="p-5 space-y-5">
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                            <div class="text-[11px] font-semibold text-slate-500 uppercase">Customer &amp; Plot</div>
                            <div class="mt-1 font-bold text-sm text-[#001935]">{{ $booking->lead?->name ?? '—' }}</div>
                            <div class="text-xs text-slate-600">{{ $booking->plot?->project?->name }} &middot; {{ $booking->plot?->plot_number }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5">
                            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Agreed Total</div>
                            <div class="mt-1 font-bold text-lg text-[#034F2F]">₹{{ number_format((float) $booking->agreed_price, 2) }}</div>
                            <div class="text-xs text-slate-600">Booking Amt: <strong>₹{{ number_format((float) ($booking->token_amount ?? 0), 2) }}</strong> &middot; Sponsor: {{ $booking->seller?->associate_code }}</div>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-sky-50/50 p-3.5">
                            <div class="text-[11px] font-semibold text-sky-700 uppercase">Total Paid</div>
                            <div class="mt-1 font-bold text-lg text-sky-900">₹{{ number_format($booking->totalPaidAmount(), 2) }}</div>
                            <div class="text-xs text-slate-600">{{ $booking->payments->count() }} Payment(s)</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5">
                            <div class="text-[11px] font-semibold text-amber-800 uppercase">Balance Due</div>
                            <div class="mt-1 font-bold text-lg text-amber-900">₹{{ number_format(max(0.0, $booking->netPayablePrice() - $booking->totalPaidAmount()), 2) }}</div>
                            @if ($booking->cancelled_at && (float) $booking->refund_amount > 0)
                                <div class="text-xs font-bold text-rose-700">Refunded: ₹{{ number_format((float) $booking->refund_amount, 2) }}</div>
                            @else
                                <div class="text-xs text-slate-600">Registry: {{ $booking->registry_status }}</div>
                            @endif
                        </div>
                    </div>

                    <x-ui.table id="booking-ledger-table" caption="Installment & Payment Ledger">
                        <thead>
                            <tr>
                                <th scope="col">Inst #</th>
                                <th scope="col">Paid Date</th>
                                <th scope="col">Mode</th>
                                <th scope="col">Reference / Txn ID</th>
                                <th scope="col">Amount</th>
                                <th scope="col">Status</th>
                                <th scope="col">Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($booking->payments as $payment)
                                <tr>
                                    <th scope="row">{{ $payment->installment_no }}</th>
                                    <td data-label="Paid Date">{{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') }}</td>
                                    <td data-label="Mode">{{ $payment->payment_mode }}</td>
                                    <td data-label="Reference">{{ $payment->bank_reference ?: ($payment->receipt_number ?: '—') }}</td>
                                    <td data-label="Amount" class="font-bold text-[#034F2F]">₹{{ number_format((float) $payment->paid_amount, 2) }}</td>
                                    <td data-label="Status">
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                            {{ $payment->verified_by ? 'Verified' : 'Recorded' }}
                                        </span>
                                    </td>
                                    <td data-label="Receipt">
                                        <a href="{{ route('admin.bookings.receipt', ['booking' => $booking, 'payment' => $payment]) }}" class="text-xs font-semibold text-[#034F2F] hover:underline">
                                            Print Receipt →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-slate-500 py-6">No payments recorded yet for this booking.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-500">
                    {{ $bookingId !== '' ? 'No booking found with ID "' . $bookingId . '".' : 'Enter a Booking Id above to view its full payment ledger.' }}
                </div>
            @endif
        </section>
    </div>
@endsection
