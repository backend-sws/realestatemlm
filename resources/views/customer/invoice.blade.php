@extends('layouts.admin')

@section('title', 'Invoice INV-' . $booking->booking_number . ' — ' . config('app.name'))
@section('page-title', 'Booking Invoice: INV-' . $booking->booking_number)

@section('content')
    <div class="receipt-wrapper space-y-3 max-w-5xl mx-auto">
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
                <button type="button" onclick="window.print()" class="btn-primary btn-sm">
                    Download / Print Invoice (PDF)
                </button>
            </div>
        </div>

        @include('partials.booking-receipt-sheet', [
            'booking' => $booking,
            'payment' => null,
            'settings' => $settings,
        ])
    </div>
@endsection
