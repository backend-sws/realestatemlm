@extends('layouts.admin')

@section('title', ($payment ? 'Payment Receipt — ' . ($payment->receipt_number ?: 'Inst #' . $payment->installment_no) : 'Booking Receipt — ' . $booking->booking_number))
@section('page-title', $payment ? 'Official Payment Receipt' : 'Official Plot Booking Receipt')

@section('content')
    @php
        $totalPaid = $booking->totalPaidAmount();
        $netPayable = $booking->netPayablePrice();
        $isFullyPaid = $netPayable > 0 && $totalPaid >= ($netPayable - 0.01);
    @endphp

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

        @include('partials.booking-receipt-sheet', [
            'booking' => $booking,
            'payment' => $payment ?? null,
            'settings' => $settings,
        ])
    </div>
@endsection
