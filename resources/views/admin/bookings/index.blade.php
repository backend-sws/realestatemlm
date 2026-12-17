@extends('layouts.admin')

@section('title', 'Bookings & Registry — ' . config('app.name'))
@section('page-title', 'Plot Bookings, Installment Payments & Registry Verification')
@section('page-subtitle', 'Plot booking tracking, pricing/refund controls, and sale eligibility milestones')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        {{-- Top Analytics & KPI Cards --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5" aria-label="Booking Analytics">
            <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#034F2F]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Bookings</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-[#001935]">{{ $analytics['total'] }}</div>
                <div class="mt-1 text-xs font-medium text-emerald-700">
                    {{ $analytics['active'] }} Active &middot; {{ $analytics['cancelled'] }} Cancelled
                </div>
            </div>

            <div class="rounded-2xl border border-sky-200 bg-white p-4 shadow-2xs border-t-4 border-t-sky-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Net Sales Value</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-sky-950">₹{{ number_format($analytics['net_sales']) }}</div>
                <div class="mt-1 text-xs font-medium text-sky-700">Active agreed value</div>
            </div>

            <div class="rounded-2xl border border-teal-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#009966]">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Collected</span>
                    <span class="rounded-full bg-[#eaf7f0] px-2 py-0.5 text-[10px] font-bold text-[#034F2F]">{{ $analytics['collection_pct'] }}%</span>
                </div>
                <div class="mt-1.5 text-2xl font-display font-bold text-[#034F2F]">₹{{ number_format($analytics['collected']) }}</div>
                <div class="mt-2 h-1.5 w-full rounded-full bg-slate-100 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-[#034F2F] to-[#009966]" style="width: {{ $analytics['collection_pct'] }}%"></div>
                </div>
            </div>

            <div class="rounded-2xl border border-orange-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#EC7308]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Balance Due</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-[#c25500]">₹{{ number_format($analytics['balance']) }}</div>
                <div class="mt-1 text-xs font-medium text-amber-700">Pending installments</div>
            </div>

            <div class="rounded-2xl border border-violet-200 bg-white p-4 shadow-2xs border-t-4 border-t-violet-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Registry &amp; Eligible</div>
                <div class="mt-1.5 text-2xl font-display font-bold text-violet-950">{{ $analytics['eligible'] }} <span class="text-sm font-normal text-slate-500">/ {{ $analytics['active'] }}</span></div>
                <div class="mt-1 text-xs font-medium text-violet-700">{{ $analytics['registry_verified'] }} Registry Verified</div>
            </div>
        </section>

        {{-- Search & Filters + New Booking CTA --}}
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <search class="w-full sm:flex-1 sm:min-w-[240px]">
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

            @if (auth()->user()->canAccess('module.bookings.create'))
                <button type="button" command="show-modal" commandfor="create-booking-modal" class="btn-saffron shrink-0">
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
                        <th scope="col">Registry &amp; Eligibility</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        @php
                            $paidAmt = $booking->totalPaidAmount();
                            $netAmt = $booking->netPayablePrice();
                            $pct = $netAmt > 0 ? min(100, round(($paidAmt / $netAmt) * 100)) : 0;
                            $pendingPayments = $booking->payments->where('verification_status', 'PENDING');
                        @endphp
                        <tr>
                            <th scope="row">
                                <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="font-bold text-[#034F2F] hover:underline">
                                    {{ $booking->booking_number }}
                                </a>
                            </th>
                            <td data-label="Customer / Plot">
                                <div class="font-semibold text-slate-900">{{ $booking->lead?->name }}</div>
                                <div class="text-xs text-slate-500">{{ $booking->plot?->project?->project_code }} / {{ $booking->plot?->plot_number }}</div>
                            </td>
                            <td data-label="Seller">{{ $booking->seller?->associate_code }}</td>
                            <td data-label="Paid / Net">
                                <div class="font-semibold text-slate-900">₹{{ number_format($paidAmt) }} <span class="text-slate-400 font-normal">/ ₹{{ number_format($netAmt) }}</span></div>
                                <div class="mt-1 h-1.5 w-28 rounded-full bg-slate-100 overflow-hidden">
                                    <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-emerald-600' : 'bg-[#EC7308]' }}" style="width: {{ $pct }}%"></div>
                                </div>
                                <div class="mt-0.5 text-[11px] {{ $booking->cancelled_at ? 'text-rose-700 font-semibold' : 'text-slate-500' }}">
                                    {{ $booking->status->label() }} ({{ $pct }}%)
                                </div>
                                @if ($pendingPayments->isNotEmpty())
                                    <div class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-100 border border-amber-300 px-2 py-0.5 text-[10px] font-bold text-amber-900">
                                        Pending Verification: ₹{{ number_format((float) $pendingPayments->sum('paid_amount'), 2) }} ({{ $pendingPayments->count() }})
                                    </div>
                                @endif
                            </td>
                            <td data-label="Eligibility">
                                <div class="text-xs mb-1">Registry: <strong>{{ $booking->registry_status }}</strong></div>
                                <div>
                                    @if ($booking->cancelled_at)
                                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-xs font-semibold text-rose-900">CANCELLED / REFUNDED</span>
                                        @if ((float) $booking->refund_amount > 0)
                                            <div class="mt-1 text-[11px] font-semibold text-rose-700">Refunded: ₹{{ number_format((float) $booking->refund_amount, 2) }}</div>
                                        @endif
                                    @elseif ($booking->isCommissionEligible())
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-900">COMMISSION ELIGIBLE</span>
                                    @else
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">PENDING CONDITIONS</span>
                                    @endif
                                </div>
                            </td>
                            <td data-label="Actions">
                                @if (!$booking->cancelled_at)
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if (auth()->user()->canAccess('module.bookings.create') || auth()->user()->canAccess('module.bookings.edit'))
                                            <button type="button" command="show-modal" commandfor="pay-booking-{{ $booking->id }}" class="btn-primary btn-sm">
                                                + Pay
                                            </button>
                                        @endif

                                        @if ($pendingPayments->isNotEmpty() && auth()->user()?->hasRole(\App\Enums\UserRole::SuperAdmin))
                                            <button type="button" command="show-modal" commandfor="verify-payments-{{ $booking->id }}" class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-[#034F2F] hover:bg-emerald-100 transition cursor-pointer">
                                                Verify / Reject Pay ({{ $pendingPayments->count() }})
                                            </button>
                                        @endif

                                        @if (auth()->user()->canAccess('module.bookings.approve'))
                                            @if ($booking->registry_status === 'VERIFIED' && $booking->sale_verified_at !== null)
                                                <button type="button" command="show-modal" commandfor="verify-booking-{{ $booking->id }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition cursor-pointer">
                                                    Registry Verified ✓
                                                </button>
                                            @else
                                                <button type="button" command="show-modal" commandfor="verify-booking-{{ $booking->id }}" class="rounded-lg border border-orange-200 bg-orange-50 px-2.5 py-1.5 text-xs font-semibold text-[#c25500] hover:bg-orange-100 transition cursor-pointer">
                                                    Verify Registry
                                                </button>
                                            @endif
                                            <button type="button" command="show-modal" commandfor="edit-booking-{{ $booking->id }}" class="btn-secondary btn-sm">
                                                Edit Pricing
                                            </button>
                                        @endif

                                        <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="btn-secondary btn-sm">
                                            Ledger
                                        </a>
                                        @if (auth()->user()->canAccess('sub.bookings.receipt') || auth()->user()->canAccess('sub.bookings.receipt.export'))
                                            @if ($booking->netPayablePrice() > 0 && $booking->totalPaidAmount() >= ($booking->netPayablePrice() - 0.01))
                                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking, 'final' => 1]) }}" class="btn-primary btn-sm">
                                                    Final Receipt
                                                </a>
                                            @else
                                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                                                    Receipt
                                                </a>
                                            @endif
                                        @endif
                                        @if (auth()->user()->canAccess('module.bookings.edit'))
                                            <a href="{{ route('admin.bookings.edit', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                                                Edit
                                            </a>
                                        @endif

                                        @if (auth()->user()->canAccess('module.bookings.delete'))
                                            @if ($pendingPayments->isNotEmpty())
                                                <button type="button" disabled title="Please verify or reject pending payment(s) first" class="rounded-lg border border-slate-200 bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-400 cursor-not-allowed">
                                                    Cancel
                                                </button>
                                            @else
                                                <button type="button" command="show-modal" commandfor="cancel-booking-{{ $booking->id }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 transition cursor-pointer">
                                                    Cancel
                                                </button>
                                            @endif
                                        @endif
                                    </div>

                                    @if ($booking->registry_document_path || $booking->payments->whereNotNull('payment_slip_path')->isNotEmpty())
                                        <div class="flex flex-wrap gap-2 pt-1.5 text-[11px]">
                                            @if ($booking->registry_document_path)
                                                <a href="{{ route('documents.registry', $booking) }}" class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800 hover:underline">
                                                    Registry PDF ↓
                                                </a>
                                            @endif
                                            @foreach ($booking->payments->whereNotNull('payment_slip_path') as $pWithSlip)
                                                <a href="{{ route('documents.payment-slip', $pWithSlip) }}" class="rounded-md bg-sky-50 px-2 py-0.5 font-semibold text-sky-800 hover:underline">
                                                    Slip #{{ $pWithSlip->installment_no }} ↓
                                                </a>
                                            @endforeach
                                        </div>
                                    @endif
                                @else
                                    <span class="text-xs text-slate-400">Locked ({{ $booking->cancelled_at->format('d M Y') }})</span>
                                @endif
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

        @if (auth()->user()->canAccess('module.bookings.create'))
            <x-ui.modal id="create-booking-modal" title="Create New Plot Booking">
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
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Mode *</label>
                            <select name="payment_mode" required class="form-control">
                                <option value="">Select Mode</option>
                                <option value="BANK_TRANSFER">BANK_TRANSFER</option>
                                <option value="UPI">UPI</option>
                                <option value="CHEQUE">CHEQUE</option>
                                <option value="CASH">CASH</option>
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
        @endif

        {{-- Clean Row Action Modals --}}
        @foreach ($bookings as $booking)
            @if (!$booking->cancelled_at)
                @if (auth()->user()->canAccess('module.bookings.create') || auth()->user()->canAccess('module.bookings.edit'))
                    <x-ui.modal :id="'pay-booking-' . $booking->id" :title="'Record Installment — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.payments.store', $booking) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            <div class="rounded-xl bg-[#eaf7f0] px-3 py-2 text-xs text-[#034F2F] space-y-0.5">
                                <div>Balance Due: <strong>₹{{ number_format(max(0.0, $booking->netPayablePrice() - $booking->totalPaidAmount()), 2) }}</strong></div>
                                <div class="text-[11px] text-amber-800">Note: Payment will stay <strong>PENDING</strong> until verified by Super Admin.</div>
                            </div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Paid Amount (₹) *</label>
                                    <input name="paid_amount" type="number" step="0.01" required placeholder="100000" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Mode *</label>
                                    <select name="payment_mode" required class="form-control">
                                        <option value="">Select Mode</option>
                                        <option value="BANK_TRANSFER">BANK TRANSFER</option>
                                        <option value="UPI">UPI</option>
                                        <option value="CHEQUE">CHEQUE</option>
                                        <option value="CASH">CASH</option>
                                        <option value="RTGS_NEFT">RTGS / NEFT</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Date *</label>
                                    <input name="paid_at" type="date" value="{{ now()->toDateString() }}" required class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Select Bank</label>
                                    <select name="bank_name" class="form-control">
                                        <option value="">{{ count($banks ?? []) > 0 ? 'Select Company Bank Account' : 'No company bank added' }}</option>
                                        @foreach ($banks ?? [] as $bank)
                                            <option value="{{ $bank }}">{{ $bank }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Reference / UTR</label>
                                    <input name="bank_reference" type="text" placeholder="UTR / Ref No." class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Slip (Optional)</label>
                                    <input name="payment_slip" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                                </div>
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-primary">Submit for Verification</button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif

                @if ($booking->payments->where('verification_status', 'PENDING')->isNotEmpty() && auth()->user()?->hasRole(\App\Enums\UserRole::SuperAdmin))
                    <x-ui.modal :id="'verify-payments-' . $booking->id" :title="'Super Admin Payment Verification — ' . $booking->booking_number">
                        <div class="space-y-3">
                            <p class="text-xs text-slate-600">Review payment details below. Verifying marks the installment as PAID, updates booking balance, and triggers associate commission.</p>
                            @foreach ($booking->payments->where('verification_status', 'PENDING') as $pendingPmt)
                                <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-3.5 space-y-2.5 text-xs">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span class="font-bold text-[#001935]">Inst #{{ $pendingPmt->installment_no }} ({{ $pendingPmt->receipt_number }})</span>
                                            <span class="ml-2 font-extrabold text-[#034F2F] text-sm">₹{{ number_format((float) $pendingPmt->paid_amount, 2) }}</span>
                                        </div>
                                        <span class="rounded-full bg-amber-200/80 px-2 py-0.5 text-[10px] font-bold text-amber-900">PENDING</span>
                                    </div>
                                    <div class="grid gap-1 sm:grid-cols-2 text-[11px] text-slate-700">
                                        <div><strong>Mode:</strong> {{ str_replace('_', ' ', (string) $pendingPmt->payment_mode) }}</div>
                                        <div><strong>Date:</strong> {{ $pendingPmt->paid_at?->format('d M Y') ?? $pendingPmt->created_at?->format('d M Y') }}</div>
                                        <div><strong>Bank:</strong> {{ $pendingPmt->bank_name ?: '—' }}</div>
                                        <div><strong>Ref / UTR:</strong> <span class="font-mono">{{ $pendingPmt->bank_reference ?: '—' }}</span></div>
                                    </div>
                                    @if ($pendingPmt->payment_slip_path)
                                        <div>
                                            <a href="{{ route('documents.payment-slip', $pendingPmt) }}" target="_blank" class="text-[11px] font-semibold text-sky-700 hover:underline">View Payment Slip ↗</a>
                                        </div>
                                    @endif
                                    <div class="flex flex-wrap items-center justify-end gap-2 pt-1 border-t border-amber-200/80">
                                        <form method="POST" action="{{ route('admin.bookings.payments.reject', [$booking, $pendingPmt]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                Reject
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.bookings.payments.verify', [$booking, $pendingPmt]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-primary btn-sm">
                                                Verify &amp; Mark Paid
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </x-ui.modal>
                @endif

                @if (auth()->user()->canAccess('module.bookings.approve'))
                    <x-ui.modal :id="'verify-booking-' . $booking->id" :title="'Verify Registry & Sale — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.verify', $booking) }}" enctype="multipart/form-data" class="space-y-4">
                            @csrf
                            @method('PATCH')
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Registry Status</label>
                                    <select name="registry_status" class="form-control">
                                        <option value="PENDING" @selected($booking->registry_status === 'PENDING')>PENDING</option>
                                        <option value="IN_PROGRESS" @selected($booking->registry_status === 'IN_PROGRESS')>IN_PROGRESS</option>
                                        <option value="VERIFIED" @selected($booking->registry_status === 'VERIFIED')>VERIFIED</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Registry Document (PDF / Image)</label>
                                    <input name="registry_document" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                                        <input type="checkbox" name="verify_sale" value="1" @checked($booking->sale_verified_at !== null) class="accent-emerald-700">
                                        <span>Mark Sale Verification OK (Commission Eligibility Gate)</span>
                                    </label>
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Verification Notes *</label>
                                    <input name="notes" type="text" required value="Verified by Sales Admin" class="form-control">
                                </div>
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-primary">Save Verification</button>
                            </div>
                        </form>
                    </x-ui.modal>

                    <x-ui.modal :id="'edit-booking-' . $booking->id" :title="'Edit Booking — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.update', $booking) }}" class="space-y-4" data-validate>
                            @csrf
                            @method('PUT')
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Agreed Price (₹) *</label>
                                    <input name="agreed_price" type="number" step="0.01" required value="{{ $booking->agreed_price }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Discount Amount (₹)</label>
                                    <input name="discount_amount" type="number" step="0.01" value="{{ $booking->discount_amount }}" class="form-control">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Terms</label>
                                    <input name="payment_terms" type="text" value="{{ is_array($booking->payment_terms) ? ($booking->payment_terms['notes'] ?? $booking->payment_terms['plan_name'] ?? '') : '' }}" class="form-control">
                                </div>
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Adjustment *</label>
                                    <input name="reason" type="text" required placeholder="Negotiated revision approved by Sales Admin" class="form-control">
                                </div>
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-primary">Update Pricing</button>
                            </div>
                        </form>
                    </x-ui.modal>

                    <x-ui.modal :id="'cancel-booking-' . $booking->id" :title="'Cancel / Refund — ' . $booking->booking_number">
                        <form method="POST" action="{{ route('admin.bookings.cancel', $booking) }}" class="space-y-4" data-validate>
                            @csrf
                            <p class="text-xs text-slate-600">
                                Cancelling releases the plot lock and posts non-destructive commission reversals if commissions were generated.
                            </p>
                            @php
                                $paidAmt = $booking->totalPaidAmount();
                                $commissionDeducted = $booking->totalCommissionGenerated();
                                $alreadyRefundedAmt = (float) ($booking->refund_amount ?? 0);
                                $maxRefund = $booking->maxRefundableAmount();
                            @endphp
                            <div class="rounded-xl border {{ $commissionDeducted > 0 ? 'border-amber-300 bg-amber-50' : 'border-slate-200 bg-slate-50' }} p-3 text-xs space-y-1.5">
                                <div class="flex justify-between">
                                    <span class="text-slate-600">Total Paid by Customer:</span>
                                    <strong class="text-slate-900">₹{{ number_format($paidAmt, 2) }}</strong>
                                </div>
                                @if ($commissionDeducted > 0)
                                    <div class="flex justify-between text-rose-700 font-semibold">
                                        <span>Commission Disbursed (Non-Refundable):</span>
                                        <span>− ₹{{ number_format($commissionDeducted, 2) }}</span>
                                    </div>
                                @endif
                                @if ($alreadyRefundedAmt > 0)
                                    <div class="flex justify-between text-slate-600">
                                        <span>Already Refunded:</span>
                                        <span>− ₹{{ number_format($alreadyRefundedAmt, 2) }}</span>
                                    </div>
                                @endif
                                <div class="flex justify-between border-t border-amber-200/80 pt-1.5 text-emerald-900 font-bold">
                                    <span>Max Refundable Amount:</span>
                                    <span>₹{{ number_format($maxRefund, 2) }}</span>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Refund Amount (₹) <span class="text-slate-400 font-normal">(Max: ₹{{ number_format($maxRefund, 2) }})</span></label>
                                <input name="refund_amount" type="number" step="0.01" min="0" max="{{ $maxRefund }}" value="{{ $maxRefund }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Cancellation Reason *</label>
                                <input name="reason" type="text" required placeholder="Customer requested cancellation" class="form-control">
                            </div>
                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-danger">Confirm Cancellation</button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif
            @endif
        @endforeach
    </div>
@endsection
