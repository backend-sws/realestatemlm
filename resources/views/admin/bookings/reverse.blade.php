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
                        <input
                            id="reverse-booking-no"
                            type="text"
                            name="booking_number"
                            list="active-bookings-list"
                            value="{{ old('booking_number') }}"
                            placeholder="e.g. BK-XXXXXXXX"
                            required
                            class="form-control"
                        >
                        <datalist id="active-bookings-list">
                            @foreach ($activeBookings as $bk)
                                <option value="{{ $bk->booking_number }}">{{ $bk->booking_number }} — {{ $bk->lead?->name }} ({{ $bk->plot?->plot_number }})</option>
                            @endforeach
                        </datalist>
                        @error('booking_number')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="reverse-refund" class="block text-xs font-semibold text-slate-700 mb-1.5">Refund Amount (₹)</label>
                        <input id="reverse-refund" type="number" step="0.01" min="0" name="refund_amount" value="{{ old('refund_amount', '0') }}" class="form-control">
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
@endsection
