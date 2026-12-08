@extends('layouts.app')

@section('title', 'Customer Portal — ' . config('app.name'))

@section('content')
    <div class="w-full max-w-[88rem] mx-auto px-4 sm:px-8 py-6 space-y-6">
        {{-- Customer Header Strip --}}
        <section class="rounded-2xl border border-[#E5DEC9] bg-gradient-to-br from-white via-[#FAF9F6] to-emerald-50/40 p-5 sm:p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-emerald-900">
                    Customer Buyer Portal
                </span>
                <h1 class="mt-2 font-display text-xl sm:text-2xl font-bold text-slate-900">{{ $customer->name }}</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    Mobile: <strong class="font-mono text-slate-900">{{ $customer->mobile }}</strong>
                    <span class="mx-2 text-slate-300">|</span>
                    Email: <strong class="text-slate-900">{{ $customer->email }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('customer.dashboard', ['tab' => 'bookings']) }}" class="btn-secondary btn-sm">
                    My Bookings ({{ $summary['bookings_count'] }})
                </a>
                <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="btn-primary btn-sm">
                    Browse Plots for Sale ({{ $summary['available_plots_count'] }})
                </a>
            </div>
        </section>

        {{-- Financial & Inventory KPI Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Buyer Summary">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Purchased / Booked Plots</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['bookings_count'] }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Total Purchase Value</div>
                <div class="mt-1 text-2xl font-bold text-slate-900">₹{{ number_format($summary['total_purchase_value'], 2) }}</div>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-4 shadow-2xs">
                <div class="text-xs font-semibold text-emerald-800">Total Amount Paid</div>
                <div class="mt-1 text-2xl font-bold text-emerald-900">₹{{ number_format($summary['total_paid'], 2) }}</div>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-amber-50/40 p-4 shadow-2xs">
                <div class="text-xs font-semibold text-amber-800">Balance Remaining</div>
                <div class="mt-1 text-2xl font-bold text-amber-900">₹{{ number_format($summary['total_balance'], 2) }}</div>
            </div>
        </section>

        {{-- Navigation Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Customer Portal Sections">
                <a href="{{ route('customer.dashboard', ['tab' => 'bookings']) }}" class="rounded-xl px-4 py-2 text-xs font-semibold transition {{ $activeTab === 'bookings' ? 'bg-emerald-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                    My Bookings &amp; Invoices ({{ $bookings->count() }})
                </a>
                <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="rounded-xl px-4 py-2 text-xs font-semibold transition {{ $activeTab === 'plots' ? 'bg-emerald-900 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100' }}">
                    Plots for Sale ({{ $availablePlots->count() }})
                </a>
            </nav>
        </div>

        {{-- TAB 1: MY BOOKINGS & INVOICES --}}
        @if ($activeTab === 'bookings')
            <section class="space-y-4">
                @forelse ($bookings as $booking)
                    @php
                        $netPrice = $booking->netPayablePrice();
                        $paidTotal = (float) $booking->payments->sum('paid_amount');
                        $balance = max(0.0, $netPrice - $paidTotal);
                        $plot = $booking->plot;
                        $project = $plot?->project;
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-sm space-y-5">
                        <div class="flex flex-wrap items-start justify-between gap-4 border-b border-slate-100 pb-4">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-emerald-900 bg-emerald-50 border border-emerald-200 rounded-md px-2.5 py-0.5">
                                        {{ $booking->booking_number }}
                                    </span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $booking->cancelled_at ? 'bg-rose-100 text-rose-900' : ($balance <= 0.01 ? 'bg-emerald-100 text-emerald-900' : 'bg-sky-100 text-sky-900') }}">
                                        {{ $booking->status?->label() ?? 'Booked' }}
                                    </span>
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-700">
                                        Registry: {{ $booking->registry_status }}
                                    </span>
                                </div>
                                <h2 class="mt-2 text-lg font-bold text-slate-900">
                                    {{ $project?->name ?? 'Project' }} — Plot {{ $plot?->plot_number ?? '-' }}
                                </h2>
                                <p class="text-xs text-slate-600 mt-0.5">
                                    {{ $project?->location ?? '' }}
                                    @if ($plot)
                                        &middot; {{ number_format((float) $plot->area, 2) }} {{ $plot->unit }}
                                        @if ($plot->facing) &middot; {{ $plot->facing }} Facing @endif
                                        @if ($plot->width_ft && $plot->length_ft) &middot; {{ $plot->width_ft }}×{{ $plot->length_ft }} ft @endif
                                    @endif
                                    @if ($project?->rera_number)
                                        &middot; RERA: <span class="font-mono">{{ $project->rera_number }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($booking->registry_document_path)
                                    <a href="{{ route('documents.registry', $booking) }}" class="btn-secondary btn-sm">
                                        Registry Paper ↓
                                    </a>
                                @endif
                                <a href="{{ route('customer.bookings.invoice', $booking) }}" class="btn-primary btn-sm">
                                    View / Print Invoice
                                </a>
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
                            <div class="overflow-x-auto">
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
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center space-y-3">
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
                @endforelse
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

                            <form method="POST" action="{{ route('customer.plots.inquire', $plot) }}" class="space-y-2 pt-2 border-t border-slate-100">
                                @csrf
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
            </section>
        @endif
    </div>
@endsection
