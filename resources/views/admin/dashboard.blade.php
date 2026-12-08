@extends('layouts.admin')

@section('title', $viewer->role->label() . ' Dashboard — ' . ($siteBrand['name'] ?? config('app.name')))
@section('page-title', $viewer->role->label() . ' Dashboard')

@section('content')
    @php
        $totalPlots = max(0, (int) $stats['total_plots']);
        $availPlots = max(0, (int) $stats['available_plots']);
        $heldPlots = max(0, (int) $stats['held_plots']);
        $bookedPlots = max(0, (int) $stats['booked_plots']);
        $soldPlots = max(0, (int) $stats['sold_plots']);

        $circumference = 2 * pi() * 44; // r = 44 -> 276.46
        $safeTotal = max(1, $totalPlots);
        $segments = [
            ['label' => 'Available', 'count' => $availPlots, 'color' => '#10b981', 'dot' => 'bg-emerald-500', 'bar' => 'bg-emerald-500'],
            ['label' => 'Held', 'count' => $heldPlots, 'color' => '#f59e0b', 'dot' => 'bg-amber-500', 'bar' => 'bg-amber-500'],
            ['label' => 'In Booking', 'count' => $bookedPlots, 'color' => '#0ea5e9', 'dot' => 'bg-sky-500', 'bar' => 'bg-sky-500'],
            ['label' => 'Sold / Registry', 'count' => $soldPlots, 'color' => '#0f766e', 'dot' => 'bg-teal-700', 'bar' => 'bg-teal-700'],
        ];

        $maxChartVal = collect($monthlySeries)->flatMap(fn (array $m) => [$m['revenue'], $m['brokerage'], $m['commission']])->max();
        $chartScale = max(1.0, (float) $maxChartVal);

        $formatShort = static function (float $amount): string {
            if ($amount >= 10000000) {
                return '₹' . number_format($amount / 10000000, 2) . ' Cr';
            }
            if ($amount >= 100000) {
                return '₹' . number_format($amount / 100000, 2) . ' L';
            }

            return '₹' . number_format($amount, 0);
        };
    @endphp

    <div class="space-y-6 w-full">
        {{-- 1. Clickable Executive KPI Grid --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key Performance Metrics">
            @if ($moduleAccess['projects'])
                <a href="{{ route('admin.projects.index') }}" class="group block rounded-2xl border border-emerald-200/80 border-t-4 border-t-emerald-500 bg-gradient-to-br from-white to-emerald-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-emerald-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-emerald-800">Total Plots</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-3xl text-slate-900">{{ number_format($totalPlots) }}</div>
                        <span class="text-xs font-semibold text-emerald-700 group-hover:translate-x-0.5 transition">Projects ({{ $stats['total_projects'] }}) →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        {{ $availPlots }} Available &bull; {{ $bookedPlots + $heldPlots }} Booked/Held &bull; {{ $soldPlots }} Sold
                    </div>
                </a>
            @endif

            @if ($moduleAccess['sales'] || $moduleAccess['finance'])
                <a href="{{ route('admin.bookings.index') }}" class="group block rounded-2xl border border-sky-200/80 border-t-4 border-t-sky-500 bg-gradient-to-br from-white to-sky-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-sky-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-sky-800">Revenue Collected</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-2xl sm:text-3xl text-slate-900">{{ $formatShort($stats['total_revenue_collected']) }}</div>
                        <span class="text-xs font-semibold text-sky-700 group-hover:translate-x-0.5 transition">Bookings →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        Booking Value: {{ $formatShort($stats['total_booking_value']) }} ({{ $stats['total_bookings'] }} sales)
                    </div>
                </a>
            @endif

            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.brokerage.index') }}" class="group block rounded-2xl border border-teal-200/80 border-t-4 border-t-teal-600 bg-gradient-to-br from-white to-teal-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-teal-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-teal-800">Net Company Profit</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-teal-100 text-teal-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="23 6 13.5 15.5 8.5 10.5 1 18"/><polyline points="17 6 23 6 23 12"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-2xl sm:text-3xl text-slate-900">{{ $formatShort($stats['net_company_profit']) }}</div>
                        <span class="text-xs font-semibold text-teal-700 group-hover:translate-x-0.5 transition">Brokerage →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        Cleared Brokerage: {{ $formatShort($stats['total_cleared_brokerage']) }}
                    </div>
                </a>

                <a href="{{ route('admin.commissions.index') }}" class="group block rounded-2xl border border-amber-200/80 border-t-4 border-t-amber-500 bg-gradient-to-br from-white to-amber-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-amber-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-amber-800">Total Commission</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-2xl sm:text-3xl text-slate-900">{{ $formatShort($stats['total_commission']) }}</div>
                        <span class="text-xs font-semibold text-amber-700 group-hover:translate-x-0.5 transition">Ledger →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        Paid/Approved: {{ $formatShort($stats['approved_paid_commission']) }} &bull; Pending: {{ $formatShort($stats['pending_commission']) }}
                    </div>
                </a>
            @endif

            @if ($moduleAccess['associates'])
                <a href="{{ route('admin.associates.index') }}" class="group block rounded-2xl border border-indigo-200/80 border-t-4 border-t-indigo-500 bg-gradient-to-br from-white to-indigo-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-indigo-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-indigo-800">Associates</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-3xl text-slate-900">{{ number_format($stats['total_associates']) }}</div>
                        <span class="text-xs font-semibold text-indigo-700 group-hover:translate-x-0.5 transition">Directory →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        {{ $stats['active_associates'] }} Active &bull; {{ $stats['pending_kyc'] }} KYC Pending
                    </div>
                </a>
            @endif

            @if ($moduleAccess['settings'] || $moduleAccess['sales'] || $moduleAccess['finance'])
                <a href="{{ $moduleAccess['settings'] ? route('admin.users.index', ['role' => 'customer']) : route('admin.bookings.index') }}" class="group block rounded-2xl border border-rose-200/80 border-t-4 border-t-rose-500 bg-gradient-to-br from-white to-rose-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-rose-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-rose-800">Customer Buyers</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-rose-100 text-rose-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-3xl text-slate-900">{{ number_format($stats['total_customers']) }}</div>
                        <span class="text-xs font-semibold text-rose-700 group-hover:translate-x-0.5 transition">Customers →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        {{ $stats['total_bookings'] }} Active Plot Bookings
                    </div>
                </a>
            @endif

            @if ($moduleAccess['sales'])
                <a href="{{ route('admin.leads.index') }}" class="group block rounded-2xl border border-violet-200/80 border-t-4 border-t-violet-500 bg-gradient-to-br from-white to-violet-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-violet-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-violet-800">CRM Leads &amp; Visits</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-3xl text-slate-900">{{ number_format($stats['total_leads']) }}</div>
                        <span class="text-xs font-semibold text-violet-700 group-hover:translate-x-0.5 transition">Leads &amp; Visits →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        {{ $stats['scheduled_visits'] }} Site Visits &bull; {{ $stats['open_inquiries'] }} Web Inquiries
                    </div>
                </a>
            @endif

            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.payouts.index') }}" class="group block rounded-2xl border border-cyan-200/80 border-t-4 border-t-cyan-600 bg-gradient-to-br from-white to-cyan-50/40 p-5 shadow-xs hover:-translate-y-0.5 hover:shadow-md hover:border-cyan-300 transition">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-display font-bold uppercase tracking-wider text-cyan-800">Payout Batches</span>
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-cyan-100 text-cyan-700">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                        </span>
                    </div>
                    <div class="mt-2 flex items-baseline justify-between gap-2">
                        <div class="font-display font-bold text-3xl text-slate-900">{{ number_format($stats['eligible_bookings']) }}</div>
                        <span class="text-xs font-semibold text-cyan-700 group-hover:translate-x-0.5 transition">Payouts →</span>
                    </div>
                    <div class="mt-1.5 text-xs text-slate-600">
                        Commission Eligible Sales &bull; {{ $stats['pending_payout_batches'] }} Open Batch(es)
                    </div>
                </a>
            @endif
        </section>

        {{-- 2. Visual Analytics Charts --}}
        <section class="grid gap-6 lg:grid-cols-12 items-stretch" aria-label="Business Charts">
            @if ($moduleAccess['finance'] || $moduleAccess['sales'])
                <div class="{{ $moduleAccess['projects'] ? 'lg:col-span-7' : 'lg:col-span-12' }} rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="font-display font-bold text-base text-slate-900">6-Month Revenue, Brokerage &amp; Commission Trend</h2>
                            <p class="text-xs text-slate-500">Monthly comparison of buyer payment collections vs cleared brokerage &amp; associate payouts</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-emerald-500"></span> Revenue</span>
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-sky-500"></span> Brokerage</span>
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-amber-500"></span> Commission</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-6 gap-2 sm:gap-4 items-end h-52 pt-4 px-1 border-b border-slate-200">
                        @foreach ($monthlySeries as $month)
                            @php
                                $revH = $month['revenue'] > 0 ? max(8, (int) round(($month['revenue'] / $chartScale) * 100)) : 3;
                                $brkH = $month['brokerage'] > 0 ? max(8, (int) round(($month['brokerage'] / $chartScale) * 100)) : 3;
                                $comH = $month['commission'] > 0 ? max(8, (int) round(($month['commission'] / $chartScale) * 100)) : 3;
                            @endphp
                            <div class="flex flex-col items-center justify-end h-full gap-2">
                                <div class="w-full flex items-end justify-center gap-1 h-40">
                                    <div
                                        title="Revenue: ₹{{ number_format($month['revenue']) }}"
                                        style="height: {{ $revH }}%"
                                        class="w-2.5 sm:w-3.5 rounded-t-md bg-emerald-500/90 hover:bg-emerald-600 transition"
                                    ></div>
                                    <div
                                        title="Cleared Brokerage: ₹{{ number_format($month['brokerage']) }}"
                                        style="height: {{ $brkH }}%"
                                        class="w-2.5 sm:w-3.5 rounded-t-md bg-sky-500/90 hover:bg-sky-600 transition"
                                    ></div>
                                    <div
                                        title="Commission: ₹{{ number_format($month['commission']) }}"
                                        style="height: {{ $comH }}%"
                                        class="w-2.5 sm:w-3.5 rounded-t-md bg-amber-500/90 hover:bg-amber-600 transition"
                                    ></div>
                                </div>
                                <div class="text-[10px] sm:text-[11px] font-semibold text-slate-600 text-center pb-1">{{ $month['label'] }}</div>
                            </div>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <a href="{{ route('admin.bookings.index') }}" class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3 hover:bg-emerald-100/70 transition">
                            <div class="text-[11px] text-emerald-800 font-semibold">Total Revenue</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_revenue_collected']) }}</div>
                        </a>
                        <a href="{{ route('admin.brokerage.index') }}" class="rounded-xl bg-sky-50/70 border border-sky-200/70 p-3 hover:bg-sky-100/70 transition">
                            <div class="text-[11px] text-sky-800 font-semibold">Total Brokerage</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_cleared_brokerage']) }}</div>
                        </a>
                        <a href="{{ route('admin.commissions.index') }}" class="rounded-xl bg-amber-50/70 border border-amber-200/70 p-3 hover:bg-amber-100/70 transition">
                            <div class="text-[11px] text-amber-800 font-semibold">Commission Pool</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_commission']) }}</div>
                        </a>
                        <a href="{{ route('admin.brokerage.index') }}" class="rounded-xl bg-teal-50/70 border border-teal-200/70 p-3 hover:bg-teal-100/70 transition">
                            <div class="text-[11px] text-teal-800 font-semibold">Company Profit</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['net_company_profit']) }}</div>
                        </a>
                    </div>
                </div>
            @endif

            @if ($moduleAccess['projects'])
                <div class="{{ ($moduleAccess['finance'] || $moduleAccess['sales']) ? 'lg:col-span-5' : 'lg:col-span-12' }} rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-5">
                    <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="font-display font-bold text-base text-slate-900">Plot Inventory Chart</h2>
                            <p class="text-xs text-slate-500">Live plot availability across all townships</p>
                        </div>
                        <a href="{{ route('admin.projects.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Manage Plots →</a>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center gap-6 py-2">
                        <div class="relative shrink-0">
                            <svg width="136" height="136" viewBox="0 0 112 112" aria-label="Plot inventory distribution chart">
                                <circle cx="56" cy="56" r="44" fill="none" stroke="#f1f5f9" stroke-width="14" />
                                @php $offset = 0.0; @endphp
                                @foreach ($segments as $seg)
                                    @if ($seg['count'] > 0 && $totalPlots > 0)
                                        @php
                                            $len = ($seg['count'] / $safeTotal) * $circumference;
                                        @endphp
                                        <circle
                                            cx="56"
                                            cy="56"
                                            r="44"
                                            fill="none"
                                            stroke="{{ $seg['color'] }}"
                                            stroke-width="14"
                                            stroke-dasharray="{{ number_format($len, 2, '.', '') }} {{ number_format($circumference, 2, '.', '') }}"
                                            stroke-dashoffset="{{ number_format(-$offset, 2, '.', '') }}"
                                            transform="rotate(-90 56 56)"
                                        />
                                        @php $offset += $len; @endphp
                                    @endif
                                @endforeach
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="font-display font-bold text-2xl text-slate-900">{{ $totalPlots }}</span>
                                <span class="text-[10px] font-semibold uppercase tracking-wider text-slate-500">Plots</span>
                            </div>
                        </div>

                        <div class="flex-1 w-full space-y-2.5 text-xs">
                            @foreach ($segments as $seg)
                                @php
                                    $pct = $totalPlots > 0 ? round(($seg['count'] / $totalPlots) * 100) : 0;
                                @endphp
                                <a href="{{ route('admin.projects.index') }}" class="block group">
                                    <div class="flex items-center justify-between font-semibold text-slate-700 mb-1">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="h-2.5 w-2.5 rounded-full {{ $seg['dot'] }}"></span>
                                            <span>{{ $seg['label'] }}</span>
                                        </span>
                                        <span class="text-slate-900">{{ $seg['count'] }} ({{ $pct }}%)</span>
                                    </div>
                                    <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                        <div style="width: {{ $pct }}%" class="h-full rounded-full {{ $seg['bar'] }} group-hover:brightness-95 transition"></div>
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <div class="rounded-xl bg-slate-50 border border-slate-200/80 px-4 py-3 flex items-center justify-between text-xs">
                        <span class="text-slate-600 font-medium">Active Townships: <strong class="text-slate-900">{{ $stats['total_projects'] }}</strong></span>
                        <a href="{{ route('admin.projects.index') }}" class="font-bold text-emerald-800 hover:underline">Open Projects &amp; Map →</a>
                    </div>
                </div>
            @endif
        </section>

        {{-- 3. Recent Bookings & Recent Associates --}}
        <div class="grid gap-6 lg:grid-cols-12 items-start">
            @if ($moduleAccess['sales'] || $moduleAccess['finance'])
                <section class="{{ $moduleAccess['associates'] ? 'lg:col-span-6' : 'lg:col-span-12' }}">
                    <x-ui.table id="recent-bookings-table" caption="Recent Plot Bookings">
                        <thead>
                            <tr>
                                <th scope="col">Booking #</th>
                                <th scope="col">Buyer &amp; Plot</th>
                                <th scope="col">Net Price</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentBookings as $booking)
                                <tr>
                                    <th scope="row">
                                        <a href="{{ route('admin.bookings.index', ['search' => $booking->booking_number]) }}" class="text-emerald-800 hover:underline">{{ $booking->booking_number }}</a>
                                    </th>
                                    <td data-label="Buyer &amp; Plot">
                                        {{ $booking->lead?->name ?? 'Buyer' }} &middot; {{ $booking->plot?->plot_number ?? '-' }}
                                    </td>
                                    <td data-label="Net Price">₹{{ number_format($booking->netPayablePrice(), 0) }}</td>
                                    <td data-label="Status">
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-[11px] font-semibold text-sky-800">
                                            {{ $booking->status?->label() ?? 'Booked' }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-slate-500 py-6">No bookings recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </section>
            @endif

            @if ($moduleAccess['associates'])
                <section class="{{ ($moduleAccess['sales'] || $moduleAccess['finance']) ? 'lg:col-span-6' : 'lg:col-span-12' }}">
                    <x-ui.table id="recent-associates-table" caption="Recent Associates">
                        <thead>
                            <tr>
                                <th scope="col">ID</th>
                                <th scope="col">Name</th>
                                <th scope="col">Sponsor</th>
                                <th scope="col">KYC</th>
                                <th scope="col">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentAssociates as $associate)
                                <tr>
                                    <th scope="row">{{ $associate->associate_code }}</th>
                                    <td data-label="Name">{{ $associate->user?->name }}</td>
                                    <td data-label="Sponsor">{{ $associate->sponsor?->associate_code ?? 'Root' }}</td>
                                    <td data-label="KYC">
                                        <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $associate->kyc_status->value === 'VERIFIED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                            {{ $associate->kyc_status->label() }}
                                        </span>
                                    </td>
                                    <td data-label="View">
                                        <a href="{{ route('admin.associates.show', $associate) }}" class="text-xs font-semibold text-emerald-700 hover:underline">Open →</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-slate-500 py-6">No associates yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </section>
            @endif
        </div>
    </div>
@endsection
