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
                        <select id="ledger-booking-id" name="booking_id" class="form-control" data-searchable="true">
                            <option value="">Select Booking (BK-...)</option>
                            @foreach ($recentBookings as $bk)
                                <option value="{{ $bk->booking_number }}" @selected($bookingId === $bk->booking_number)>
                                    {{ $bk->booking_number }} — {{ $bk->lead?->name }} ({{ $bk->plot?->plot_number }}) — {{ $bk->status->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <button type="submit" class="btn-primary">Search</button>
                    </div>
                </div>
            </form>
        </section>

        {{-- Booking Ledger Details --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">
                    Booking Ledger {{ $booking ? '— ' . $booking->booking_number : '' }}
                </h3>
                @if ($booking)
                    <div class="flex flex-wrap items-center gap-2">
                        @if (! $booking->cancelled_at && auth()->user()->canAccess('module.bookings.edit'))
                            <a href="{{ route('admin.bookings.edit', ['booking' => $booking]) }}" class="btn-secondary btn-sm">
                                Edit Booking
                            </a>
                        @endif
                        @if ($booking->maxRefundableAmount() > 0.01)
                            <a href="{{ route('admin.bookings.reverse') }}" class="btn-secondary btn-sm">
                                Reverse / Refund
                            </a>
                        @endif
                        @if (auth()->user()->canAccess('sub.bookings.receipt') || auth()->user()->canAccess('sub.bookings.receipt.export'))
                            @if ($booking->netPayablePrice() > 0 && $booking->totalPaidAmount() >= ($booking->netPayablePrice() - 0.01))
                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking, 'final' => 1]) }}" class="btn-primary btn-sm">
                                    Final Receipt (With Discount)
                                </a>
                            @else
                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="btn-primary btn-sm">
                                    Download / Print Receipt
                                </a>
                            @endif
                        @endif
                        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $booking->cancelled_at ? 'bg-rose-100 text-rose-800' : 'bg-[#eaf7f0] text-[#034F2F]' }}">
                            {{ $booking->status->label() }}
                        </span>
                    </div>
                @endif
            </div>

            @if ($booking)
                @php
                    $terms = is_array($booking->payment_terms) ? $booking->payment_terms : [];
                    $planName = $terms['plan_name'] ?? ($terms['notes'] ?? 'Standard Plan');
                    $bookingAmt = (float) ($booking->token_amount ?? ($terms['booking_amount'] ?? 0));
                    $totalPaid = $booking->totalPaidAmount();
                    $netPayable = $booking->netPayablePrice();
                    $refundedAmt = (float) ($booking->refund_amount ?? 0);
                    $balanceDue = $booking->cancelled_at ? 0.0 : max(0.0, $netPayable - $totalPaid);
                    $netRetained = max(0.0, $totalPaid - $refundedAmt);
                @endphp
                <div class="p-5 space-y-6">
                    {{-- KPI Summary --}}
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5">
                            <div class="text-[11px] font-semibold text-emerald-700 uppercase">Net Agreed Total</div>
                            <div class="mt-1 font-bold text-lg text-[#034F2F]">₹{{ number_format($netPayable, 2) }}</div>
                            @if ((float) $booking->discount_amount > 0)
                                <div class="text-[11px] text-emerald-800">Gross ₹{{ number_format((float) $booking->agreed_price, 2) }} − Disc ₹{{ number_format((float) $booking->discount_amount, 2) }}</div>
                            @endif
                            <div class="text-xs text-slate-600">Booking Amt (Token): <strong>₹{{ number_format($bookingAmt, 2) }}</strong></div>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-sky-50/50 p-3.5">
                            <div class="text-[11px] font-semibold text-sky-700 uppercase">Total Paid by Customer</div>
                            <div class="mt-1 font-bold text-lg text-sky-900">₹{{ number_format($totalPaid, 2) }}</div>
                            <div class="text-xs text-slate-600">{{ $booking->payments->count() }} Payment(s) &middot; {{ $planName }}</div>
                        </div>
                        @if ($booking->cancelled_at)
                            <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3.5">
                                <div class="text-[11px] font-semibold text-rose-800 uppercase">Total Refunded</div>
                                <div class="mt-1 font-bold text-lg text-rose-900">₹{{ number_format($refundedAmt, 2) }}</div>
                                <div class="text-xs text-rose-700">Cancelled: {{ $booking->cancelled_at->format('d M Y') }}</div>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5">
                                <div class="text-[11px] font-semibold text-amber-800 uppercase">Net Retained / Remaining</div>
                                <div class="mt-1 font-bold text-lg text-amber-900">₹{{ number_format($netRetained, 2) }}</div>
                                <div class="text-xs text-slate-600">Max additional refundable</div>
                            </div>
                        @else
                            <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5">
                                <div class="text-[11px] font-semibold text-amber-800 uppercase">Balance Due</div>
                                <div class="mt-1 font-bold text-lg text-amber-900">₹{{ number_format($balanceDue, 2) }}</div>
                                <div class="text-xs text-slate-600">Registry: {{ $booking->registry_status }}</div>
                            </div>
                            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
                                <div class="text-[11px] font-semibold text-slate-500 uppercase">Commission Eligibility</div>
                                <div class="mt-1 font-bold text-sm text-[#001935]">
                                    {{ $booking->isCommissionEligible() ? 'Eligible (Active)' : 'Pending Payment' }}
                                </div>
                                <div class="text-xs text-slate-600">Associate: {{ $booking->seller?->associate_code ?? '—' }} ({{ number_format($booking->resolvedCommissionRate(), 2) }}%)</div>
                            </div>
                        @endif
                    </div>

                    {{-- Full Customer, Associate & Plot Specification Grid --}}
                    <div class="grid gap-4 md:grid-cols-3">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-1.5 text-xs">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Customer &amp; Nominee</div>
                            <div><strong>Name:</strong> {{ $booking->lead?->name ?? '—' }}</div>
                            <div><strong>Mobile:</strong> {{ $booking->lead?->mobile ?? '—' }}</div>
                            <div><strong>Email:</strong> {{ $booking->lead?->email ?: '—' }}</div>
                            <div><strong>Nominee:</strong> {{ ! empty($terms['nominee_name']) ? $terms['nominee_name'] . (! empty($terms['nominee_relationship']) ? ' (' . $terms['nominee_relationship'] . ')' : '') : '—' }}</div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-1.5 text-xs">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Project &amp; Plot Details</div>
                            <div><strong>Project:</strong> {{ $booking->plot?->project?->name ?? '—' }}</div>
                            <div><strong>Block:</strong> {{ $booking->plot?->block?->name ?? ($booking->plot?->block_sector ?? '—') }}</div>
                            <div><strong>Plot No:</strong> <span class="font-bold text-[#034F2F]">{{ $booking->plot?->plot_number ?? '—' }}</span> ({{ number_format((float) ($booking->plot?->area ?? 0), 2) }} {{ $booking->plot?->unit ?? 'sq.ft' }})</div>
                            <div><strong>Booking Date:</strong> {{ $terms['booking_date'] ?? $booking->created_at?->format('d M Y') }}</div>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4 space-y-1.5 text-xs">
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pricing &amp; Advisor Breakup</div>
                            <div><strong>Associate:</strong> {{ $booking->seller?->associate_code ?? '—' }} — {{ $booking->seller?->user?->name ?? '—' }}</div>
                            <div><strong>Commission Rate:</strong> {{ number_format($booking->resolvedCommissionRate(), 2) }}%</div>
                            <div><strong>Rate / Sqft:</strong> {{ isset($terms['rate_per_sqft']) ? '₹' . number_format((float) $terms['rate_per_sqft'], 2) : '—' }}</div>
                            <div><strong>PLC / Other:</strong> ₹{{ number_format((float) ($terms['plc_charges'] ?? 0), 2) }} / ₹{{ number_format((float) ($terms['other_charges'] ?? 0), 2) }}</div>
                            <div><strong>Payment Plan:</strong> {{ $planName }}</div>
                        </div>
                    </div>

                    {{-- Payment History Table --}}
                    <div>
                        <h4 class="font-display text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Customer Payment &amp; Installment Ledger</h4>
                        <x-ui.table id="booking-ledger-table" caption="Installment & Payment Ledger">
                            <thead>
                                <tr>
                                    <th scope="col">Inst #</th>
                                    <th scope="col">Receipt No</th>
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
                                        <td data-label="Receipt No" class="font-mono text-xs">{{ $payment->receipt_number ?: '—' }}</td>
                                        <td data-label="Paid Date">{{ $payment->paid_at?->format('d M Y') ?? $payment->created_at?->format('d M Y') }}</td>
                                        <td data-label="Mode">{{ str_replace('_', ' ', (string) $payment->payment_mode) }}</td>
                                        <td data-label="Reference">{{ $payment->bank_reference ?: '—' }}</td>
                                        <td data-label="Amount" class="font-bold text-[#034F2F]">₹{{ number_format((float) $payment->paid_amount, 2) }}</td>
                                        <td data-label="Status">
                                            @php
                                                $vStatus = (string) ($payment->verification_status ?? 'VERIFIED');
                                            @endphp
                                            @if ($vStatus === 'PENDING')
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                                        Pending Verification
                                                    </span>
                                                    @if (auth()->user()?->hasRole(\App\Enums\UserRole::SuperAdmin))
                                                        <form method="POST" action="{{ route('admin.bookings.payments.verify', [$booking, $payment]) }}" class="inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="rounded bg-[#034F2F] px-2 py-0.5 text-[11px] font-bold text-white hover:bg-[#023b23] cursor-pointer">Verify</button>
                                                        </form>
                                                        <form method="POST" action="{{ route('admin.bookings.payments.reject', [$booking, $payment]) }}" class="inline">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="rounded bg-rose-600 px-2 py-0.5 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer">Reject</button>
                                                        </form>
                                                    @endif
                                                </div>
                                            @elseif ($vStatus === 'REJECTED')
                                                <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">
                                                    Rejected
                                                </span>
                                            @else
                                                <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                                    Verified
                                                </span>
                                            @endif
                                        </td>
                                        <td data-label="Receipt">
                                            @if (auth()->user()->canAccess('sub.bookings.receipt') || auth()->user()->canAccess('sub.bookings.receipt.export'))
                                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking, 'payment' => $payment]) }}" class="text-xs font-semibold text-[#034F2F] hover:underline">
                                                    Download / Print Receipt →
                                                </a>
                                            @else
                                                <span class="text-xs text-slate-400">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-slate-500 py-6">No payments recorded yet for this booking.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>

                    {{-- Refund History (when cancelled / refunded) --}}
                    @if ($refundLogs->isNotEmpty())
                        <div>
                            <h4 class="font-display text-xs font-bold uppercase tracking-wider text-rose-700 mb-2">Cancellation &amp; Refund Tranches</h4>
                            <x-ui.table id="booking-refund-logs-table" caption="Cancellation & Refund History">
                                <thead>
                                    <tr>
                                        <th scope="col">Date &amp; Time</th>
                                        <th scope="col">Action</th>
                                        <th scope="col">Refund Tranche</th>
                                        <th scope="col">Cumulative Refund</th>
                                        <th scope="col">By</th>
                                        <th scope="col">Reason</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($refundLogs as $log)
                                        @php
                                            $afterData = is_array($log->after_data) ? $log->after_data : [];
                                            $tranche = (float) ($afterData['tranche_amount'] ?? ($afterData['refund_amount'] ?? 0));
                                            $cumulative = (float) ($afterData['refund_amount'] ?? 0);
                                        @endphp
                                        <tr>
                                            <td class="whitespace-nowrap text-xs">{{ $log->created_at?->format('d M Y, h:i A') }}</td>
                                            <td class="font-semibold text-xs text-rose-800">{{ $log->action === 'BOOKING_ADDITIONAL_REFUND' ? 'Additional Refund' : 'Booking Cancelled' }}</td>
                                            <td class="font-bold text-rose-700">₹{{ number_format($tranche, 2) }}</td>
                                            <td class="font-semibold text-slate-800">₹{{ number_format($cumulative, 2) }}</td>
                                            <td class="text-xs text-slate-600">{{ $log->actor?->name ?? 'System' }}</td>
                                            <td class="text-xs text-slate-600">{{ $log->reason }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-ui.table>
                        </div>
                    @endif

                    {{-- Commission & Reversal Entries for this Booking --}}
                    <div>
                        <h4 class="font-display text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Associate Commission &amp; Reversal Ledger ({{ $booking->commissionLedgers->count() }})</h4>
                        <x-ui.table id="booking-commissions-table" caption="Booking Commission Entries">
                            <thead>
                                <tr>
                                    <th scope="col">Associate</th>
                                    <th scope="col">Type</th>
                                    <th scope="col">Commission Rate (%)</th>
                                    <th scope="col">Base Amount</th>
                                    <th scope="col">Commission</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($booking->commissionLedgers as $comm)
                                    @php $isRev = (float) $comm->amount < 0; @endphp
                                    <tr class="{{ $isRev ? 'bg-rose-50/50' : '' }}">
                                        <th scope="row">{{ $comm->associate?->associate_code }} — {{ $comm->associate?->user?->name }}</th>
                                        <td data-label="Type" class="text-xs font-semibold">{{ $comm->income_type->label() }}</td>
                                        <td data-label="Rate" class="text-xs font-semibold text-indigo-700">{{ number_format((float) $comm->rank_snapshot_rate, 2) }}%</td>
                                        <td data-label="Base" class="text-xs">₹{{ number_format((float) $comm->commission_base, 2) }}</td>
                                        <td data-label="Commission" class="font-bold {{ $isRev ? 'text-rose-700' : 'text-[#034F2F]' }}">₹{{ number_format((float) $comm->amount, 2) }}</td>
                                        <td data-label="Status">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $isRev || $comm->status === \App\Enums\CommissionStatus::Reversed ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                                {{ $comm->status->label() }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-slate-500 py-5">No commission entries generated for this booking yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </div>
            @else
                <div class="p-8 text-center text-sm text-slate-500">
                    {{ $bookingId !== '' ? 'No booking found with ID "' . $bookingId . '".' : 'Select a Booking Id above to view its complete ledger, payment receipts, refund history, and commissions.' }}
                </div>
            @endif
        </section>
    </div>
@endsection
