@extends('layouts.admin')

@section('title', 'Customer Portal — ' . config('app.name'))
@section('page-title', 'Customer Buyer Portal')

@section('content')
    <div class="space-y-5 w-full">
        @php $custCompletion = $customer->profileCompletionPercent(); @endphp

        {{-- TAB 0: CUSTOMER DASHBOARD OVERVIEW --}}
        @if ($activeTab === 'overview')
            <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3" aria-label="Buyer Summary">
                <div style="background: linear-gradient(135deg, #2b6cb0 0%, #1a365d 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4 relative overflow-hidden">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-2xl font-bold">#</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Purchased / Booked Plots</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">{{ $summary['bookings_count'] }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #4f46e5 0%, #312e81 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4 relative overflow-hidden">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Total Purchase Value</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($summary['total_purchase_value'], 2) }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4 relative overflow-hidden">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Total Amount Paid</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($summary['total_paid'], 2) }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4 relative overflow-hidden">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Balance Remaining</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($summary['total_balance'], 2) }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #0ea5e9 0%, #0369a1 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4 relative overflow-hidden">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-2xl font-bold">%</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Profile Completion</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">{{ $custCompletion }}%</div>
                    </div>
                </div>
            </section>

            {{-- Personal Information & My Sponsor Summary Panels --}}
            <section class="grid gap-5 lg:grid-cols-2">
                <div class="rounded-2xl border border-orange-200 bg-white shadow-xs overflow-hidden">
                    <div style="background-color: #EC7308;" class="px-5 py-3 text-white font-display text-sm font-bold">
                        Personal Information
                    </div>
                    <div class="p-5 space-y-3 text-xs">
                        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                            @if (! empty($customer->profile_photo_path))
                                <img src="{{ route('profile.photo', $customer) }}" alt="{{ $customer->name }} Photo" style="width: 44px; height: 44px;" class="rounded-full object-cover border border-emerald-200 shrink-0">
                            @else
                                <span style="width: 44px; height: 44px;" class="inline-flex items-center justify-center rounded-full bg-[#eaf7f0] text-[#034F2F] font-display font-bold text-base shrink-0">
                                    {{ strtoupper(substr((string) $customer->name, 0, 2)) }}
                                </span>
                            @endif
                            <div>
                                <div class="text-base font-bold text-[#001935]">{{ $customer->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $customer->email }}</div>
                            </div>
                        </div>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Phone</dt><dd class="font-mono font-semibold">{{ $customer->mobile }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">City / State</dt><dd class="font-medium">{{ collect([$customer->city, $customer->state])->filter()->implode(', ') ?: '—' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Profile Status</dt><dd class="font-semibold text-[#034F2F]">{{ $custCompletion }}% Complete {{ $customer->is_profile_locked ? '(Locked)' : '' }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="rounded-2xl border border-indigo-200 bg-white shadow-xs overflow-hidden">
                    <div style="background-color: #4f46e5;" class="px-5 py-3 text-white font-display text-sm font-bold">
                        My Sponsor / Advisor &amp; Account Summary
                    </div>
                    <div class="p-5 text-xs">
                        <dl class="space-y-2.5">
                            @if ($customer->referredByAssociate)
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Advisor Name</dt><dd class="font-bold text-[#001935]">{{ $customer->referredByAssociate->user?->name ?? 'Advisor' }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Advisor ID</dt><dd class="font-mono font-bold text-[#034F2F]">{{ $customer->referredByAssociate->associate_code }}</dd></div>
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Advisor Mobile</dt><dd class="font-mono">{{ $customer->referredByAssociate->user?->mobile ?? '—' }}</dd></div>
                            @else
                                <div class="flex justify-between gap-2"><dt class="text-slate-500">Advisor</dt><dd class="font-bold text-[#034F2F]">Direct Company (Official Desk)</dd></div>
                            @endif
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Total Booked Plots</dt><dd class="font-bold">{{ $summary['bookings_count'] }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Total Paid / Balance</dt><dd class="font-semibold text-[#034F2F]">₹{{ number_format($summary['total_paid'], 2) }} Paid &middot; ₹{{ number_format($summary['total_balance'], 2) }} Due</dd></div>
                        </dl>
                    </div>
                </div>
            </section>
        @endif

        {{-- TAB 1: MY BOOKINGS & INVOICES (Simple List + View Details Modal) --}}
        @if ($activeTab === 'bookings')
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div style="background-color: #0b1c5d;" class="px-5 py-3 text-white font-display text-sm font-bold flex items-center justify-between gap-3">
                    <span>My Plot Bookings ({{ $bookings->count() }})</span>
                    <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="rounded-md bg-white/15 px-3 py-1 text-xs font-semibold text-white hover:bg-white/25">+ Browse Plots</a>
                </div>
                <div class="p-5">
                    @if ($bookings->isEmpty())
                        <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-10 text-center space-y-3">
                            <h2 class="text-base font-bold text-slate-900">No Plot Bookings Linked Yet</h2>
                            <p class="text-xs text-slate-600 max-w-lg mx-auto">
                                Bookings created with your registered mobile (<strong class="font-mono">{{ $customer->mobile }}</strong>) or email (<strong class="font-mono">{{ $customer->email }}</strong>) appear here automatically with full invoices and receipts.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="btn-primary btn-sm">
                                    Browse Available Plots for Sale
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="overflow-x-auto border border-slate-200 rounded-lg">
                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-700 font-semibold">
                                    <tr>
                                        <th class="px-3 py-2.5 text-left">S.N.</th>
                                        <th class="px-3 py-2.5 text-left">Booking No.</th>
                                        <th class="px-3 py-2.5 text-left">Project / Plot</th>
                                        <th class="px-3 py-2.5 text-right">Net Payable</th>
                                        <th class="px-3 py-2.5 text-right">Amount Paid</th>
                                        <th class="px-3 py-2.5 text-right">Balance Due</th>
                                        <th class="px-3 py-2.5 text-left">Status</th>
                                        <th class="px-3 py-2.5 text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 bg-white">
                                    @foreach ($bookings as $booking)
                                        @php
                                            $netPrice = $booking->netPayablePrice();
                                            $paidTotal = (float) $booking->payments->sum('paid_amount');
                                            $balance = max(0.0, $netPrice - $paidTotal);
                                            $plot = $booking->plot;
                                            $project = $plot?->project;
                                        @endphp
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-3 py-3 font-medium text-slate-700">{{ $loop->iteration }}</td>
                                            <td class="px-3 py-3 font-mono font-bold text-[#034F2F]">{{ $booking->booking_number }}</td>
                                            <td class="px-3 py-3">
                                                <div class="font-semibold text-slate-900">{{ $project?->name ?? 'Project' }} — Plot {{ $plot?->plot_number ?? '-' }}</div>
                                                <div class="text-[11px] text-slate-500">
                                                    {{ $project?->location ?? '' }}
                                                    @if ($plot) &middot; {{ number_format((float) $plot->area, 2) }} {{ $plot->unit }} @endif
                                                </div>
                                            </td>
                                            <td class="px-3 py-3 text-right font-semibold text-slate-900">₹{{ number_format($netPrice, 2) }}</td>
                                            <td class="px-3 py-3 text-right font-bold text-emerald-700">₹{{ number_format($paidTotal, 2) }}</td>
                                            <td class="px-3 py-3 text-right font-bold text-amber-700">₹{{ number_format($balance, 2) }}</td>
                                            <td class="px-3 py-3">
                                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $booking->cancelled_at ? 'bg-rose-100 text-rose-900' : ($balance <= 0.01 ? 'bg-emerald-100 text-emerald-900' : 'bg-sky-100 text-sky-900') }}">
                                                    {{ $booking->status?->label() ?? 'Booked' }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-3 text-center whitespace-nowrap space-x-1.5">
                                                <button type="button" command="show-modal" commandfor="cust-booking-modal-{{ $booking->id }}" style="background-color: #2563eb;" class="inline-block rounded px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 cursor-pointer">
                                                    View Details
                                                </button>
                                                <a href="{{ route('customer.bookings.invoice', $booking) }}" class="btn-primary btn-sm">
                                                    Invoice
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        {{-- Booking Detail Modals --}}
                        @foreach ($bookings as $booking)
                            @php
                                $netPrice = $booking->netPayablePrice();
                                $paidTotal = (float) $booking->payments->sum('paid_amount');
                                $balance = max(0.0, $netPrice - $paidTotal);
                                $plot = $booking->plot;
                                $project = $plot?->project;
                            @endphp
                            <x-ui.modal id="cust-booking-modal-{{ $booking->id }}" :title="$booking->booking_number . ' — ' . ($project?->name ?? 'Project') . ' (Plot ' . ($plot?->plot_number ?? '-') . ')'">
                                <div class="space-y-4">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $booking->cancelled_at ? 'bg-rose-100 text-rose-900' : ($balance <= 0.01 ? 'bg-emerald-100 text-emerald-900' : 'bg-sky-100 text-sky-900') }}">
                                                {{ $booking->status?->label() ?? 'Booked' }}
                                            </span>
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                                Registry: {{ $booking->registry_status }}
                                            </span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            @if ($booking->registry_document_path)
                                                <a href="{{ route('documents.registry', $booking) }}" class="btn-secondary btn-sm">Registry Paper ↓</a>
                                            @endif
                                            <a href="{{ route('customer.bookings.invoice', $booking) }}" class="btn-primary btn-sm">View / Print Invoice</a>
                                        </div>
                                    </div>

                                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 text-xs">
                                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                                            <div class="text-slate-500">Agreed Plot Price</div>
                                            <div class="mt-1 text-sm font-bold text-slate-900">₹{{ number_format((float) $booking->agreed_price, 2) }}</div>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                                            <div class="text-slate-500">Discount Applied</div>
                                            <div class="mt-1 text-sm font-bold text-slate-900">₹{{ number_format((float) $booking->discount_amount, 2) }}</div>
                                        </div>
                                        <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
                                            <div class="text-slate-500">Net Payable Price</div>
                                            <div class="mt-1 text-sm font-bold text-slate-900">₹{{ number_format($netPrice, 2) }}</div>
                                        </div>
                                        <div class="rounded-xl bg-emerald-50/70 border border-emerald-200 p-3">
                                            <div class="text-emerald-800">Amount Paid</div>
                                            <div class="mt-1 text-sm font-bold text-emerald-900">₹{{ number_format($paidTotal, 2) }}</div>
                                        </div>
                                        <div class="rounded-xl bg-amber-50/70 border border-amber-200 p-3">
                                            <div class="text-amber-800">Balance Due</div>
                                            <div class="mt-1 text-sm font-bold text-amber-900">₹{{ number_format($balance, 2) }}</div>
                                        </div>
                                    </div>

                                    <div>
                                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Payment Receipts &amp; Installment History</h3>
                                        <div class="overflow-x-auto border border-slate-200 rounded-lg">
                                            <table class="min-w-full divide-y divide-slate-200 text-xs">
                                                <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                                    <tr>
                                                        <th class="px-3 py-2">#</th>
                                                        <th class="px-3 py-2">Receipt No.</th>
                                                        <th class="px-3 py-2">Payment Date</th>
                                                        <th class="px-3 py-2">Mode</th>
                                                        <th class="px-3 py-2">Reference / UTR</th>
                                                        <th class="px-3 py-2">Slip</th>
                                                        <th class="px-3 py-2 text-right">Amount Paid</th>
                                                    </tr>
                                                </thead>
                                                <tbody class="divide-y divide-slate-100">
                                                    @forelse ($booking->payments as $payment)
                                                        <tr>
                                                            <td class="px-3 py-2 font-semibold text-slate-700">{{ $payment->installment_no }}</td>
                                                            <td class="px-3 py-2 font-mono text-emerald-900">{{ $payment->receipt_number ?: 'RCPT-' . $payment->id }}</td>
                                                            <td class="px-3 py-2 text-slate-600">{{ $payment->paid_at?->format('d M Y') ?? '-' }}</td>
                                                            <td class="px-3 py-2">{{ $payment->payment_mode }}</td>
                                                            <td class="px-3 py-2 font-mono text-slate-600">{{ $payment->bank_reference ?: '-' }}</td>
                                                            <td class="px-3 py-2">
                                                                @if ($payment->payment_slip_path)
                                                                    <a href="{{ route('documents.payment-slip', $payment) }}" class="font-semibold text-emerald-800 hover:underline">Download ↓</a>
                                                                @else
                                                                    <span class="text-slate-400">—</span>
                                                                @endif
                                                            </td>
                                                            <td class="px-3 py-2 text-right font-bold text-slate-900">₹{{ number_format((float) $payment->paid_amount, 2) }}</td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="7" class="px-3 py-3 text-center text-slate-500">No payments recorded yet.</td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </x-ui.modal>
                        @endforeach
                    @endif
                </div>
            </section>
        @endif

        {{-- TAB 2: PLOTS FOR SALE --}}
        @if ($activeTab === 'plots')
            <section class="space-y-5">
                <form method="GET" action="{{ route('customer.dashboard') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-wrap items-end gap-3">
                    <input type="hidden" name="tab" value="plots">
                    <div class="flex-1 min-w-[200px]">
                        <label for="cust-plot-search" class="block text-xs font-semibold text-slate-700 mb-1">Search Plot / Facing / Location</label>
                        <input id="cust-plot-search" name="search" type="text" value="{{ $search }}" placeholder="A-101, East, Corridor..." class="form-control">
                    </div>
                    <div class="w-full sm:w-64">
                        <label for="cust-project-filter" class="block text-xs font-semibold text-slate-700 mb-1">Project</label>
                        <select id="cust-project-filter" name="project_id" class="form-control">
                            <option value="">All Projects</option>
                            @foreach ($projects as $proj)
                                <option value="{{ $proj->id }}" @selected($projectFilter === $proj->id)>{{ $proj->name }} ({{ $proj->location }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter Plots</button>
                        <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="btn-secondary">Reset</a>
                    </div>
                </form>

                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @forelse ($availablePlots as $plot)
                        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-bold text-emerald-900">
                                        Available
                                    </span>
                                    @if ($plot->is_corner)
                                        <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">
                                            Corner Plot
                                        </span>
                                    @endif
                                </div>

                                <div>
                                    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
                                        {{ $plot->project?->name }} &middot; {{ $plot->project?->location }}
                                    </div>
                                    <h3 class="text-lg font-bold text-slate-900 mt-0.5">
                                        Plot {{ $plot->plot_number }}
                                        @if ($plot->block_sector)
                                            <span class="text-xs font-medium text-slate-500">({{ $plot->block_sector }})</span>
                                        @endif
                                    </h3>
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-xs bg-slate-50 rounded-xl p-3 border border-slate-200/70">
                                    <div>
                                        <span class="text-slate-500 block">Area</span>
                                        <span class="font-bold text-slate-900">{{ number_format((float) $plot->area, 2) }} {{ $plot->unit }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Price</span>
                                        <span class="font-bold text-emerald-900">₹{{ number_format($plot->netPrice(), 0) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Facing</span>
                                        <span class="font-semibold text-slate-800">{{ $plot->facing ?: 'Standard' }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-500 block">Road / Dimensions</span>
                                        <span class="font-semibold text-slate-800">
                                            @if ($plot->width_ft && $plot->length_ft)
                                                {{ $plot->width_ft }}×{{ $plot->length_ft }}ft
                                            @elseif ($plot->front_road_width_ft)
                                                {{ $plot->front_road_width_ft }}ft Road
                                            @else
                                                Standard Layout
                                            @endif
                                        </span>
                                    </div>
                                </div>

                                @if (is_array($plot->project?->documents) && count($plot->project->documents) > 0)
                                    <div class="flex flex-wrap gap-1.5 pt-1">
                                        @foreach ($plot->project->documents as $docIdx => $pDoc)
                                            <a href="{{ route('documents.project', ['project' => $plot->project, 'index' => $docIdx]) }}" class="rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-900 hover:bg-sky-100">
                                                {{ $pDoc['title'] ?? 'Brochure' }} ↓
                                            </a>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            @php
                                $alreadyInquired = $myPlotInquiries->contains(fn ($inq) => str_starts_with((string) $inq->plot_dimension, $plot->plot_number . ' '));
                            @endphp
                            <form method="POST" action="{{ route('customer.plots.inquire', $plot) }}" class="space-y-2 pt-2 border-t border-slate-100">
                                @csrf
                                @if ($alreadyInquired)
                                    <div class="inline-flex items-center gap-1 rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800">
                                        ✓ Enquiry Submitted
                                    </div>
                                @endif
                                <input name="notes" type="text" placeholder="Optional note (e.g. Weekend site visit)" class="form-control text-xs">
                                <button type="submit" class="btn-secondary w-full justify-center">
                                    Request Callback / Book Visit
                                </button>
                            </form>
                        </div>
                    @empty
                        <div class="md:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">
                            No available plots matched your current filters.
                        </div>
                    @endforelse
                </div>

                {{-- My Plot Enquiry History --}}
                <div class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="font-display text-sm font-bold text-slate-900">My Plot Enquiry History ({{ $myPlotInquiries->count() }})</h3>
                            <p class="text-[11px] text-slate-500">Track all plot callback / site visit requests you have submitted.</p>
                        </div>
                    </div>
                    <div class="p-4">
                        <x-ui.table id="customer-plot-inquiries-table" caption="My Plot Enquiry Requests">
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Project / Location</th>
                                    <th scope="col">Plot</th>
                                    <th scope="col">Your Note</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($myPlotInquiries as $inq)
                                    @php
                                        $inqBadge = match ($inq->status) {
                                            'CONVERTED' => 'bg-emerald-100 text-emerald-900',
                                            'CONTACTED' => 'bg-sky-100 text-sky-900',
                                            'ARCHIVED' => 'bg-slate-100 text-slate-700',
                                            default => 'bg-amber-100 text-amber-900',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-slate-600">{{ $inq->created_at?->format('d M Y, h:i A') }}</td>
                                        <th scope="row">{{ $inq->preferred_area }}</th>
                                        <td data-label="Plot" class="font-semibold text-slate-800">{{ $inq->plot_dimension }}</td>
                                        <td data-label="Your Note" class="text-xs text-slate-600">{{ $inq->notes }}</td>
                                        <td data-label="Status">
                                            <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $inqBadge }}">{{ $inq->status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-slate-500 py-6">You have not submitted any plot enquiry requests yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </div>
            </section>
        @endif

        {{-- TAB 3: CUSTOMER PROFILE & PHOTO --}}
        @if ($activeTab === 'profile')
            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">My Profile &amp; Account Details</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Update your contact number, address, profile photo, or account password.</p>
                    </div>
                </div>

                @if ($errors->any())
                    <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs text-rose-800 space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs">
                    <span class="font-bold text-[#034F2F]">Profile {{ $custCompletion }}% Complete</span>
                    <div class="h-2 w-32 rounded-full bg-slate-200 overflow-hidden">
                        <div class="h-full rounded-full {{ $custCompletion >= 80 ? 'bg-[#009966]' : 'bg-[#EC7308]' }}" style="width: {{ $custCompletion }}%"></div>
                    </div>
                </div>

                @if ($customer->is_profile_locked)
                    <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs text-amber-950">
                        <strong>Profile Verified &amp; Locked by Admin:</strong> Your profile details are locked and cannot be edited directly. If you need any correction, please raise a <a href="{{ route('customer.dashboard', ['tab' => 'support']) }}" class="font-bold underline">Helpdesk Ticket</a>.
                    </div>
                @endif

                <form method="POST" action="{{ route('customer.profile.update') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf
                    @method('PUT')
                    <fieldset @disabled($customer->is_profile_locked) class="space-y-6 disabled:opacity-75">

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 flex flex-wrap items-center gap-5">
                        @if (! empty($customer->profile_photo_path))
                            <img src="{{ route('profile.photo', $customer) }}" alt="{{ $customer->name }} Photo" style="width: 64px; height: 64px;" class="rounded-full object-cover border-2 border-emerald-200 shadow-xs shrink-0">
                        @else
                            <span style="width: 64px; height: 64px;" class="inline-flex shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#034F2F] to-[#009966] text-white font-display text-xl font-bold shadow-xs">
                                {{ strtoupper(substr((string) $customer->name, 0, 2)) }}
                            </span>
                        @endif

                        <div class="flex-1 min-w-0 space-y-2">
                            <label for="cust-photo" class="block text-xs font-bold text-slate-800">Profile Photo (PNG / JPG / WEBP)</label>
                            <input id="cust-photo" name="profile_photo" type="file" accept="image/*" class="form-control bg-white text-xs">
                            @if (! empty($customer->profile_photo_path))
                                <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-medium cursor-pointer">
                                    <input type="checkbox" name="remove_photo" value="1" class="accent-rose-600">
                                    <span>Remove current profile photo</span>
                                </label>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sponsor / Advisor</label>
                            <input type="text" readonly value="{{ $customer->referredByAssociate ? $customer->referredByAssociate->associate_code . ' — ' . ($customer->referredByAssociate->user?->name ?? '') : 'Direct Company Customer' }}" class="form-control bg-slate-100 text-slate-600">
                        </div>
                        <div>
                            <label for="cust-name" class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                            <input id="cust-name" name="name" type="text" required value="{{ old('name', $customer->name) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-father" class="block text-xs font-semibold text-slate-700 mb-1">Father / Husband Name</label>
                            <input id="cust-father" name="father_husband_name" type="text" value="{{ old('father_husband_name', $customer->father_husband_name) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-mobile" class="block text-xs font-semibold text-slate-700 mb-1">Mobile Number *</label>
                            <input id="cust-mobile" name="mobile" type="text" inputmode="numeric" maxlength="10" pattern="[6-9][0-9]{9}" title="Enter valid 10-digit Indian mobile number" required value="{{ old('mobile', $customer->mobile) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address *</label>
                            <input id="cust-email" name="email" type="email" required value="{{ old('email', $customer->email) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-gender" class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                            <select id="cust-gender" name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                @foreach (['Male', 'Female', 'Other'] as $g)
                                    <option value="{{ $g }}" @selected(old('gender', $customer->gender) === $g)>{{ $g }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="cust-dob" class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                            <input id="cust-dob" name="date_of_birth" type="date" value="{{ old('date_of_birth', $customer->date_of_birth?->format('Y-m-d')) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-pan" class="block text-xs font-semibold text-slate-700 mb-1">PAN No.</label>
                            <input id="cust-pan" name="pan_number" type="text" maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}" title="Format: ABCDE1234F" value="{{ old('pan_number', $customer->pan_number) }}" placeholder="XXXXX9999X" class="form-control uppercase">
                        </div>
                        <div>
                            <label for="cust-country" class="block text-xs font-semibold text-slate-700 mb-1">Country</label>
                            <input id="cust-country" name="country" type="text" value="{{ old('country', $customer->country ?? 'India') }}" class="form-control">
                        </div>
                        @php
                            $indiaStatesCust = config('india_locations.states', []);
                            $selectedCustState = old('state', $customer->state);
                            $selectedCustDistrict = old('district', $customer->district);
                        @endphp
                        <div>
                            <label for="cust-portal-state" class="block text-xs font-semibold text-slate-700 mb-1">Select State</label>
                            <select id="cust-portal-state" name="state" class="form-control" data-searchable="true">
                                <option value="">Select State</option>
                                @foreach (array_keys($indiaStatesCust) as $st)
                                    <option value="{{ $st }}" @selected($selectedCustState === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="cust-portal-district" class="block text-xs font-semibold text-slate-700 mb-1">Select District</label>
                            <select id="cust-portal-district" name="district" class="form-control" data-searchable="true">
                                <option value="">Select District</option>
                                @if ($selectedCustState && isset($indiaStatesCust[$selectedCustState]))
                                    @foreach ($indiaStatesCust[$selectedCustState] as $dist)
                                        <option value="{{ $dist }}" @selected($selectedCustDistrict === $dist)>{{ $dist }}</option>
                                    @endforeach
                                @endif
                            </select>
                        </div>
                        <div>
                            <label for="cust-city" class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                            <input id="cust-city" name="city" type="text" value="{{ old('city', $customer->city) }}" placeholder="e.g. Patna, Bihar" class="form-control">
                        </div>
                        <div>
                            <label for="cust-landmark" class="block text-xs font-semibold text-slate-700 mb-1">Landmark</label>
                            <input id="cust-landmark" name="landmark" type="text" value="{{ old('landmark', $customer->landmark) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-pin" class="block text-xs font-semibold text-slate-700 mb-1">Pincode</label>
                            <input id="cust-pin" name="pincode" type="text" inputmode="numeric" maxlength="6" pattern="[1-9][0-9]{5}" title="Enter valid 6-digit Indian PIN code" placeholder="e.g. 800001" value="{{ old('pincode', $customer->pincode) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-address" class="block text-xs font-semibold text-slate-700 mb-1">Residential Address</label>
                            <input id="cust-address" name="address" type="text" value="{{ old('address', $customer->address) }}" placeholder="House No, Street, Area..." class="form-control">
                        </div>
                        <div>
                            <label for="cust-nominee" class="block text-xs font-semibold text-slate-700 mb-1">Nominee Name</label>
                            <input id="cust-nominee" name="nominee_name" type="text" value="{{ old('nominee_name', $customer->nominee_name) }}" class="form-control">
                        </div>
                        <div>
                            <label for="cust-relation" class="block text-xs font-semibold text-slate-700 mb-1">Nominee Relation</label>
                            <input id="cust-relation" name="nominee_relation" type="text" value="{{ old('nominee_relation', $customer->nominee_relation) }}" placeholder="Spouse, Son, Father" class="form-control">
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                        <div class="text-xs font-bold text-slate-800">Change Password (Optional — leave blank to keep existing)</div>
                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="cust-cur-pw" class="block text-xs font-semibold text-slate-700 mb-1">Current Password</label>
                                <input id="cust-cur-pw" name="current_password" type="password" class="form-control bg-white">
                            </div>
                            <div>
                                <label for="cust-new-pw" class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
                                <input id="cust-new-pw" name="new_password" type="password" minlength="8" class="form-control bg-white">
                            </div>
                            <div>
                                <label for="cust-conf-pw" class="block text-xs font-semibold text-slate-700 mb-1">Confirm New Password</label>
                                <input id="cust-conf-pw" name="new_password_confirmation" type="password" minlength="8" class="form-control bg-white">
                            </div>
                        </div>
                    </div>

                    <div>
                        @if (! $customer->is_profile_locked)
                            <button type="submit" class="btn-primary">Save Profile Changes</button>
                        @endif
                    </div>
                    </fieldset>
                </form>
            </section>
        @endif

        {{-- TAB 4: HELPDESK & SUPPORT TICKETS --}}
        @if ($activeTab === 'support')
            <div class="grid gap-6 lg:grid-cols-12 items-start">
                <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm space-y-5">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Raise a Helpdesk Request</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Facing any issue with your booking, payment slip, invoice, or site visit? Write to our support team.</p>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4 text-xs text-emerald-950 space-y-1">
                        <div class="font-bold">Direct Buyer Support Desk</div>
                        @if (! empty($siteBrand['phone']))
                            <div>Phone: <strong>{{ $siteBrand['phone'] }}</strong></div>
                        @endif
                        @if (! empty($siteBrand['email']))
                            <div>Email: <strong>{{ $siteBrand['email'] }}</strong></div>
                        @endif
                        <div>Hours: {{ $siteBrand['hours'] ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST' }}</div>
                    </div>

                    <form method="POST" action="{{ route('customer.tickets.store') }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="cust-tkt-cat" class="block text-xs font-semibold text-slate-700 mb-1">Issue Category *</label>
                            <select id="cust-tkt-cat" name="category" required class="form-control">
                                <option value="BOOKING">Plot Booking / Allotment</option>
                                <option value="PAYMENT">Payment / Receipt Issue</option>
                                <option value="INVOICE">Invoice / Registry Papers</option>
                                <option value="SITE_VISIT">Site Visit Assistance</option>
                                <option value="PROFILE">Account / Profile Update</option>
                                <option value="GENERAL">Other Query</option>
                            </select>
                        </div>

                        <div>
                            <label for="cust-tkt-sub" class="block text-xs font-semibold text-slate-700 mb-1">Subject *</label>
                            <input id="cust-tkt-sub" name="subject" type="text" required placeholder="e.g. Receipt slip correction for Plot A-101" class="form-control">
                        </div>

                        <div>
                            <label for="cust-tkt-msg" class="block text-xs font-semibold text-slate-700 mb-1">Details / Message *</label>
                            <textarea id="cust-tkt-msg" name="message" rows="4" required placeholder="Please describe your question or issue clearly..." class="form-control"></textarea>
                        </div>

                        <button type="submit" class="btn-primary w-full justify-center">Submit Helpdesk Ticket</button>
                    </form>
                </section>

                <section class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">My Support Tickets ({{ $tickets->count() }})</h2>
                        <p class="text-xs text-slate-500">Track team responses and status updates on your submitted issues.</p>
                    </div>

                    <div class="space-y-3">
                        @forelse ($tickets as $tkt)
                            <article class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-bold text-slate-900">{{ $tkt->ticket_number }}</span>
                                        <span class="rounded-full bg-white border border-slate-200 px-2.5 py-0.5 text-[10px] font-bold text-slate-700">{{ $tkt->category }}</span>
                                    </div>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ in_array($tkt->status, ['RESOLVED', 'CLOSED'], true) ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                        {{ $tkt->status }}
                                    </span>
                                </div>

                                <h3 class="text-sm font-bold text-slate-900">{{ $tkt->subject }}</h3>
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $tkt->message }}</p>

                                @if ($tkt->admin_reply)
                                    <div class="mt-2 rounded-lg border border-emerald-200 bg-emerald-50/80 p-3 text-xs text-emerald-950">
                                        <div class="font-bold text-emerald-900">Support Team Reply:</div>
                                        <p class="mt-0.5">{{ $tkt->admin_reply }}</p>
                                    </div>
                                @endif

                                <div class="text-[11px] text-slate-400">
                                    Submitted: {{ $tkt->created_at?->format('d M Y, h:i A') }}
                                </div>
                            </article>
                        @empty
                            <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-xs text-slate-500">
                                You have not raised any helpdesk tickets yet.
                            </div>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif
    </div>

    <script>
        (function () {
            const indiaStates = @json(config('india_locations.states', []));
            const stateSel = document.getElementById('cust-portal-state');
            const districtSel = document.getElementById('cust-portal-district');
            const initialDistrict = @json(old('district', $customer->district));

            function syncDistricts(preserve) {
                if (!stateSel || !districtSel) return;
                const list = indiaStates[stateSel.value] || [];
                const target = preserve ? (initialDistrict || '') : '';
                districtSel.innerHTML = '<option value="">Select District</option>';
                list.forEach(function (d) {
                    const o = document.createElement('option');
                    o.value = d;
                    o.textContent = d;
                    if (d === target) o.selected = true;
                    districtSel.appendChild(o);
                });
                districtSel.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (stateSel && districtSel) {
                stateSel.addEventListener('change', function () { syncDistricts(false); });
                syncDistricts(true);
            }
        })();
    </script>
@endsection
