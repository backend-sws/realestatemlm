@extends('layouts.admin')

@section('title', 'Reverse Booking — Booking')
@section('page-title', 'Booking — Reverse Flexi Booking')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Flexi Booking Reverse</h2>
                <p class="text-[11px] mt-0.5">Cancel/reverse a booking, release plot lock, and post any required commission reversal</p>
            </div>

            <form method="POST" action="{{ route('admin.bookings.reverse.store') }}" class="p-5 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label for="reverse-booking-no" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking No : <span class="text-rose-600">*</span></label>
                        <select id="reverse-booking-no" name="booking_number" required class="form-control" data-searchable="true">
                            <option value="">Select Booking</option>
                            @foreach ($activeBookings as $bk)
                                @php
                                    $paidBk = $bk->totalPaidAmount();
                                    $refundedBk = (float) ($bk->refund_amount ?? 0);
                                    $remainingBk = max(0.0, $paidBk - $refundedBk);
                                @endphp
                                <option
                                    value="{{ $bk->booking_number }}"
                                    data-paid="{{ $paidBk }}"
                                    data-refunded="{{ $refundedBk }}"
                                    data-remaining="{{ $remainingBk }}"
                                    data-cancelled="{{ $bk->cancelled_at ? '1' : '0' }}"
                                    @selected(old('booking_number') === $bk->booking_number)
                                >
                                    {{ $bk->booking_number }} — {{ $bk->lead?->name }} ({{ $bk->plot?->plot_number }}) — Paid: ₹{{ number_format($paidBk, 0) }}@if ($bk->cancelled_at) | Refunded: ₹{{ number_format($refundedBk, 0) }} | Rem: ₹{{ number_format($remainingBk, 0) }}@endif
                                </option>
                            @endforeach
                        </select>
                        @error('booking_number')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reverse-refund" class="block text-xs font-semibold text-slate-700 mb-1.5">Refund Amount (₹)</label>
                        <input id="reverse-refund" type="number" step="0.01" min="0" name="refund_amount" value="{{ old('refund_amount', '0') }}" class="form-control">
                        <p id="reverse-paid-hint" class="mt-1 text-[11px] text-slate-500">Select a booking to view customer's paid amount (max refundable).</p>
                        @error('refund_amount')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reverse-reason" class="block text-xs font-semibold text-slate-700 mb-1.5">Reversal Reason</label>
                        <input id="reverse-reason" type="text" name="reason" value="{{ old('reason') }}" placeholder="Customer cancellation / adjustment" class="form-control">
                    </div>
                </div>

                <div class="pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const sel = document.getElementById('reverse-booking-no');
            const hint = document.getElementById('reverse-paid-hint');
            const refundInput = document.getElementById('reverse-refund');
            if (!sel || !hint) return;
            function syncPaidHint() {
                const opt = sel.options[sel.selectedIndex];
                const paid = opt ? parseFloat(opt.dataset.paid || '0') : 0;
                const refunded = opt ? parseFloat(opt.dataset.refunded || '0') : 0;
                const remaining = opt ? parseFloat(opt.dataset.remaining || '0') : 0;
                const isCancelled = opt && opt.dataset.cancelled === '1';

                if (sel.value && !isNaN(paid)) {
                    if (isCancelled) {
                        hint.textContent = 'Already Cancelled | Paid: ₹' + paid.toLocaleString('en-IN', { minimumFractionDigits: 2 }) + ' | Refunded: ₹' + refunded.toLocaleString('en-IN', { minimumFractionDigits: 2 }) + ' | Remaining Refundable: ₹' + remaining.toLocaleString('en-IN', { minimumFractionDigits: 2 });
                    } else {
                        hint.textContent = 'Total Paid by Customer: ₹' + paid.toLocaleString('en-IN', { minimumFractionDigits: 2 }) + ' (all booking commissions will also be reversed).';
                    }
                    if (refundInput) refundInput.max = remaining;
                } else {
                    hint.textContent = "Select a booking to view customer's paid amount (max refundable).";
                    if (refundInput) refundInput.removeAttribute('max');
                }
            }
            sel.addEventListener('change', syncPaidHint);
            syncPaidHint();
        })();
    </script>
@endsection
