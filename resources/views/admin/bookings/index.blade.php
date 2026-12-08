@extends('layouts.admin')

@section('title', 'Bookings & Registry — ' . config('app.name'))
@section('page-title', 'Plot Bookings, Installment Payments & Registry Verification')
@section('page-subtitle', 'Concurrency-locked plot booking, edit/refund controls, and configurable sale eligibility milestones')

@section('content')
    <div class="space-y-5 w-full">
        {{-- Search & Filters + New Booking CTA --}}
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <search class="flex-1 min-w-[300px]">
                <form method="GET" action="{{ route('admin.bookings.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Search Booking / Customer / Plot</label>
                        <input type="search" name="search" value="{{ $search }}" placeholder="BK-2026..., A-101..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach ($plotStatuses as $st)
                                <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Registry Status</label>
                        <select name="registry_status" class="form-control">
                            <option value="">All Registry States</option>
                            @foreach (['PENDING', 'IN_PROGRESS', 'VERIFIED'] as $rs)
                                <option value="{{ $rs }}" @selected($registryFilter === $rs)>{{ $rs }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Eligibility</label>
                        <select name="eligibility" class="form-control">
                            <option value="">All Eligibility</option>
                            <option value="eligible" @selected($eligibilityFilter === 'eligible')>Commission Eligible</option>
                            <option value="pending" @selected($eligibilityFilter === 'pending')>Pending Conditions</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.bookings.index') }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                <button type="button" command="show-modal" commandfor="create-booking-modal" class="btn-primary shrink-0">
                    + New Plot Booking
                </button>
            @endif
        </div>

        <section class="space-y-4">
            <x-ui.table id="bookings-table" :caption="'Plot Bookings & Eligibility Status (' . $bookings->total() . ' total)'">
                <thead>
                    <tr>
                        <th scope="col">Booking No.</th>
                        <th scope="col">Customer / Plot</th>
                        <th scope="col">Seller</th>
                        <th scope="col">Paid / Net (₹)</th>
                        <th scope="col">Registry & Eligibility</th>
                        <th scope="col">Payments, Verification & Edit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <th scope="row">{{ $booking->booking_number }}</th>
                            <td data-label="Customer / Plot">
                                <div class="font-semibold text-slate-900">{{ $booking->lead?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->plot?->project?->project_code }} / {{ $booking->plot?->plot_number }}</div>
                            </td>
                            <td data-label="Seller">{{ $booking->seller?->associate_code }}</td>
                            <td data-label="Paid / Net">
                                <div class="font-semibold text-slate-900">₹{{ number_format($booking->totalPaidAmount()) }} / ₹{{ number_format($booking->netPayablePrice()) }}</div>
                                <div class="text-[11px] {{ $booking->cancelled_at ? 'text-rose-700 font-semibold' : 'text-slate-500' }}">
                                    Status: {{ $booking->status->label() }}
                                </div>
                            </td>
                            <td data-label="Eligibility">
                                <div class="text-xs mb-1">Registry: <strong>{{ $booking->registry_status }}</strong></div>
                                <div>
                                    @if ($booking->cancelled_at)
                                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-900">CANCELLED / REFUNDED</span>
                                    @elseif ($booking->isCommissionEligible())
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-900">COMMISSION ELIGIBLE</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">PENDING CONDITIONS</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Actions">
                                <div class="space-y-2">
                                    @if (!$booking->cancelled_at)
                                        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin, \App\Enums\UserRole::FinanceAdmin))
                                            <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" enctype="multipart/form-data" class="flex flex-wrap gap-1.5 items-center">
                                                @csrf
                                                <input name="paid_amount" type="number" step="0.01" required placeholder="Amount" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-24">
                                                <input type="hidden" name="payment_mode" value="BANK_TRANSFER">
                                                <input name="bank_reference" type="text" placeholder="Ref" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-20">
                                                <input name="payment_slip" type="file" accept=".pdf,.jpg,.jpeg,.png" title="Upload Payment Slip (Optional)" class="rounded-lg border border-slate-200 px-1.5 py-0.5 text-[10px] w-36 bg-white">
                                                <button type="submit" class="btn-primary btn-sm">+ Pay</button>
                                            </form>
                                        @endif

                                        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                                            <form method="POST" action="{{ route('admin.bookings.verify', $booking) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <select name="registry_status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                                    <option value="PENDING" @selected($booking->registry_status === 'PENDING')>PENDING</option>
                                                    <option value="IN_PROGRESS" @selected($booking->registry_status === 'IN_PROGRESS')>IN_PROGRESS</option>
                                                    <option value="VERIFIED" @selected($booking->registry_status === 'VERIFIED')>VERIFIED</option>
                                                </select>
                                                <label class="text-[11px] flex items-center gap-1">
                                                    <input type="checkbox" name="verify_sale" value="1" @checked($booking->sale_verified_at !== null) class="accent-emerald-800"> Sale OK
                                                </label>
                                                <input name="registry_document" type="file" accept=".pdf,.jpg,.jpeg,.png" title="Upload Registry Paper (Optional)" class="rounded-lg border border-slate-200 px-1.5 py-0.5 text-[10px] w-36 bg-white">
                                                <input type="hidden" name="notes" value="Verified by Sales Admin">
                                                <button type="submit" class="btn-secondary btn-sm">Verify</button>
                                            </form>

                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                <button type="button" command="show-modal" commandfor="edit-booking-{{ $booking->id }}" class="btn-secondary btn-sm">
                                                    Edit Pricing
                                                </button>
                                                <button type="button" command="show-modal" commandfor="cancel-booking-{{ $booking->id }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800 hover:bg-rose-100 cursor-pointer">
                                                    Cancel / Refund
                                                </button>
                                            </div>
                                        @endif

                                        @if ($booking->registry_document_path || $booking->payments->whereNotNull('payment_slip_path')->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5 pt-1 text-[11px]">
                                                @if ($booking->registry_document_path)
                                                    <a href="{{ route('documents.registry', $booking) }}" class="font-semibold text-emerald-800 hover:underline">
                                                        Registry PDF ↓
                                                    </a>
                                                @endif
                                                @foreach ($booking->payments->whereNotNull('payment_slip_path') as $pWithSlip)
                                                    <a href="{{ route('documents.payment-slip', $pWithSlip) }}" class="font-semibold text-sky-800 hover:underline">
                                                        Slip #{{ $pWithSlip->installment_no }} ↓
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    @else
                                        <span class="text-xs text-slate-400">Locked ({{ $booking->cancelled_at->format('d M Y') }})</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-slate-500 py-8">No bookings matched your filters. Click <strong>+ New Plot Booking</strong> to create one.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            @if ($bookings->hasPages())
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                    {{ $bookings->links() }}
                </div>
            @endif
        </section>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
            <x-ui.modal id="create-booking-modal" title="Create Concurrency-Locked Booking">
                <form method="POST" action="{{ route('admin.bookings.store') }}" class="space-y-4" data-validate>
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Lead *</label>
                            <select name="customer_lead_id" class="form-control" required>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}">#{{ $lead->id }} — {{ $lead->name }} ({{ $lead->normalized_mobile }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Available / Held Plot *</label>
                            <select name="plot_id" class="form-control" required>
                                @foreach ($availablePlots as $plot)
                                    <option value="{{ $plot->id }}">{{ $plot->project?->project_code }} / {{ $plot->plot_number }} (₹{{ number_format((float) $plot->base_price) }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Primary Closing Associate *</label>
                            <select name="seller_associate_id" class="form-control" required>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}">{{ $assoc->associate_code }} — {{ $assoc->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Agreed Price (₹) *</label>
                            <input name="agreed_price" type="number" step="0.01" required placeholder="2000000" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Token Amount (₹)</label>
                            <input name="token_amount" type="number" step="0.01" value="100000" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Mode</label>
                            <select name="payment_mode" class="form-control">
                                <option value="BANK_TRANSFER">BANK_TRANSFER</option>
                                <option value="UPI">UPI</option>
                                <option value="CHEQUE">CHEQUE</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Reference</label>
                            <input name="bank_reference" type="text" placeholder="UTR / Ref" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Confirm Plot Booking</button>
                    </div>
                </form>
            </x-ui.modal>

            @foreach ($bookings as $booking)
                @if (!$booking->cancelled_at)
                    <x-ui.modal id="edit-booking-{{ $booking->id }}" :title="'Edit Booking — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="space-y-4">
                            @csrf
                            @method('PUT')
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Agreed Price (₹) *</label>
                                    <input type="number" step="0.01" name="agreed_price" value="{{ $booking->agreed_price }}" required class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Discount Amount (₹)</label>
                                    <input type="number" step="0.01" name="discount_amount" value="{{ $booking->discount_amount }}" class="form-control">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Terms / Notes</label>
                                    <input type="text" name="payment_terms" value="{{ is_array($booking->payment_terms) ? ($booking->payment_terms['notes'] ?? '') : $booking->payment_terms }}" class="form-control">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Adjustment *</label>
                                    <input type="text" name="reason" required placeholder="Approved discount or milestone correction" class="form-control">
                                </div>
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-primary">Update Booking</button>
                            </div>
                        </form>
                    </x-ui.modal>

                    <x-ui.modal id="cancel-booking-{{ $booking->id }}" :title="'Cancel & Refund Booking — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-4">
                            @csrf
                            <p class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-900">
                                Cancelling releases the plot back for future booking (status set to Refunded/Cancelled) while preserving this financial record in the audit trail.
                            </p>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Refund Amount (₹)</label>
                                <input type="number" step="0.01" name="refund_amount" value="{{ $booking->totalPaidAmount() }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Cancellation Reason *</label>
                                <input type="text" name="reason" required placeholder="Customer requested cancellation" class="form-control">
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="rounded-xl bg-rose-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-rose-800 cursor-pointer">Confirm Cancellation</button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif
            @endforeach
        @endif
    </div>
@endsection
