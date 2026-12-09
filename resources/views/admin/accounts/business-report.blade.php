@extends('layouts.admin')

@section('title', 'Business Report — ' . config('app.name'))
@section('page-title', 'Business Report')
@section('page-subtitle', 'Dashboard › Accounts › Business Report')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Total Collected Business</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($totalBusiness, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-300">Payment Receipts</p>
                <p class="mt-2 text-2xl font-bold">{{ $payments->count() }}</p>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Search Criteria</h2>
            </div>
            <form method="GET" action="{{ route('admin.accounts.business-report') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Id</label>
                        <input type="text" name="booking_id" value="{{ $bookingIdFilter }}" placeholder="e.g., BK-2026-0001" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Id / Name</label>
                        <input type="text" name="customer_id" value="{{ $customerIdFilter }}" placeholder="Customer code or name" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Business Type</label>
                        <select name="business_type" class="form-control">
                            <option value="">All Types</option>
                            @foreach (['TOKEN' => 'Token / Booking', 'INSTALLMENT' => 'Installment / EMI'] as $val => $label)
                                <option value="{{ $val }}" @selected($businessType === $val)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Associate Id / Name</label>
                        <input type="text" name="associate_id" value="{{ $associateIdFilter }}" placeholder="e.g., RE-1001" class="form-control">
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.accounts.business-report') }}" class="btn-danger">Cancel</a>
                    <a href="{{ route('admin.accounts.business-report', array_filter(['from_date' => $fromDate, 'to_date' => $toDate, 'booking_id' => $bookingIdFilter, 'customer_id' => $customerIdFilter, 'business_type' => $businessType, 'associate_id' => $associateIdFilter, 'export' => 'csv'])) }}" class="btn-outline">Excel (CSV)</a>
                </div>
            </form>
        </section>

        <x-ui.table id="accounts-business-report-table" caption="Business Report">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Payment Date</th>
                    <th scope="col">Booking ID</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Associate</th>
                    <th scope="col">Project &amp; Plot</th>
                    <th scope="col">Business Type</th>
                    <th scope="col">Paid Amount (₹)</th>
                    <th scope="col">Mode</th>
                    <th scope="col">Ref No.</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($payments as $idx => $payment)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $payment->paid_at?->format('d-m-Y') }}</td>
                        <th scope="row" class="font-mono text-xs">{{ $payment->booking?->booking_number }}</th>
                        <td>{{ $payment->booking?->lead?->name }} <span class="text-xs text-slate-500 font-mono">({{ $payment->booking?->lead?->customer_code ?? '—' }})</span></td>
                        <td>{{ $payment->booking?->seller?->user?->name }} <span class="text-xs text-slate-500 font-mono">({{ $payment->booking?->seller?->associate_code ?? '—' }})</span></td>
                        <td>{{ $payment->booking?->plot?->project?->name }} / {{ $payment->booking?->plot?->plot_number }}</td>
                        <td>{{ $payment->installment_no > 0 ? 'Installment #' . $payment->installment_no : 'Token / Booking' }}</td>
                        <td class="font-bold text-emerald-700">₹{{ number_format((float) $payment->paid_amount, 2) }}</td>
                        <td>{{ $payment->payment_mode ?? '—' }}</td>
                        <td class="font-mono text-xs">{{ $payment->bank_reference ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10" class="text-center py-8 text-slate-500">No business payments match your search criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
