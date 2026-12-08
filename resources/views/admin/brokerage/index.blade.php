@extends('layouts.admin')

@section('title', 'Brokerage Receipts — ' . config('app.name'))
@section('page-title', 'Company Brokerage Receipts & Commissionable Base')
@section('page-subtitle', 'Finance confirmation & adjustments of cleared brokerage net of GST and external broker shares')

@section('content')
    <div class="space-y-5 w-full">
        {{-- Search & Date Filter + Confirm Receipt CTA --}}
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <search class="w-full sm:flex-1 sm:min-w-[240px]">
                <form method="GET" action="{{ route('admin.brokerage.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Search Invoice or Booking No.</label>
                        <input type="search" name="search" value="{{ $search }}" placeholder="INV-2026..., BK-..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cleared From</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Cleared To</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.brokerage.index') }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
                <button type="button" command="show-modal" commandfor="create-brokerage-modal" class="btn-primary shrink-0">
                    + Confirm Brokerage
                </button>
            @endif
        </div>

        <section class="space-y-4">
            <x-ui.table id="brokerage-receipts-table" :caption="'Confirmed Brokerage Receipts (' . $receipts->total() . ' total)'">
                <thead>
                    <tr>
                        <th scope="col">Invoice No.</th>
                        <th scope="col">Booking / Plot</th>
                        <th scope="col">Gross (₹)</th>
                        <th scope="col">GST / Ext (₹)</th>
                        <th scope="col">Commissionable Base (₹)</th>
                        <th scope="col">Cleared Date</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($receipts as $receipt)
                        <tr>
                            <th scope="row">{{ $receipt->invoice_number }}</th>
                            <td data-label="Booking">{{ $receipt->booking?->booking_number }} ({{ $receipt->booking?->plot?->plot_number }})</td>
                            <td data-label="Gross">₹{{ number_format((float) $receipt->gross_brokerage, 2) }}</td>
                            <td data-label="Deductions">₹{{ number_format((float) $receipt->gst_tax_component + (float) $receipt->external_broker_share, 2) }}</td>
                            <td data-label="Commissionable Base" class="font-bold text-emerald-900">₹{{ number_format((float) $receipt->commissionable_brokerage, 2) }}</td>
                            <td data-label="Cleared Date">{{ $receipt->cleared_date?->format('d M Y') }}</td>
                            <td data-label="Actions">
                                @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
                                    <button type="button" command="show-modal" commandfor="edit-receipt-{{ $receipt->id }}" class="btn-secondary btn-sm">
                                        Edit
                                    </button>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-slate-500 py-8">No brokerage receipts matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            @if ($receipts->hasPages())
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                    {{ $receipts->links() }}
                </div>
            @endif
        </section>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
            <x-ui.modal id="create-brokerage-modal" title="Confirm Cleared Brokerage Receipt">
                <form method="POST" action="{{ route('admin.brokerage.store') }}" class="space-y-4" data-validate>
                    @csrf
                    <p class="text-xs text-slate-600">Commissionable Base = Gross Brokerage − GST/Tax − External Broker Share.</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Booking *</label>
                            <select name="booking_id" class="form-control" required>
                                @foreach ($bookings as $booking)
                                    <option value="{{ $booking->id }}">{{ $booking->booking_number }} — {{ $booking->plot?->plot_number }} ({{ $booking->lead?->name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Invoice No. *</label>
                            <input name="invoice_number" type="text" required placeholder="INV-2026-001" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gross Brokerage (₹) *</label>
                            <input name="gross_brokerage" type="number" step="0.01" required placeholder="47200" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">GST / Tax Component (₹)</label>
                            <input name="gst_tax_component" type="number" step="0.01" value="0" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">External Broker Share (₹)</label>
                            <input name="external_broker_share" type="number" step="0.01" value="0" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Cleared Date *</label>
                            <input name="cleared_date" type="date" value="{{ now()->toDateString() }}" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                            <input name="notes" type="text" placeholder="Bank statement verified" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Confirm Brokerage</button>
                    </div>
                </form>
            </x-ui.modal>

            @foreach ($receipts as $receipt)
                <x-ui.modal id="edit-receipt-{{ $receipt->id }}" :title="'Edit Brokerage Receipt — ' . $receipt->invoice_number">
                    <form method="POST" action="{{ route('admin.brokerage.update', $receipt) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Gross Brokerage (₹) *</label>
                                <input type="number" step="0.01" name="gross_brokerage" value="{{ $receipt->gross_brokerage }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">GST / Tax Component (₹)</label>
                                <input type="number" step="0.01" name="gst_tax_component" value="{{ $receipt->gst_tax_component }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">External Broker Share (₹)</label>
                                <input type="number" step="0.01" name="external_broker_share" value="{{ $receipt->external_broker_share }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Cleared Date *</label>
                                <input type="date" name="cleared_date" value="{{ $receipt->cleared_date?->toDateString() }}" required class="form-control">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Notes</label>
                                <input type="text" name="notes" value="{{ $receipt->notes }}" class="form-control">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Adjustment *</label>
                                <input type="text" name="reason" required placeholder="Corrected GST deduction per final invoice" class="form-control">
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Update Receipt</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
        @endif
    </div>
@endsection
