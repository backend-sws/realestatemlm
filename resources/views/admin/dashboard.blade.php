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

        $maxChartVal = collect($monthlySeries)->flatMap(fn (array $m) => [$m['revenue'], max(0, $m['profit']), $m['commission']])->max();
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
        {{-- 1. Reference-Matched Colorful 4-Column Dashboard Cards --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Key Performance Metrics">
            @if ($moduleAccess['customers'] ?? false)
                <a href="{{ route('admin.customers.index') }}" style="background-color: #123c69;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['total_customers']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/90">Customer Buyers</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['projects'])
                <a href="{{ route('admin.plot-management.report') }}" style="background-color: #e8a838;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($totalPlots) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Total Plots</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M19 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2zm-1 14H6l4-5 3 3.7 2-2.5L18 17z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['bookings'] ?? false)
                <a href="{{ route('admin.bookings.index', ['status' => 'PARTIALLY_PAID']) }}" style="background-color: #71788a;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['installment_bookings']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/90">Installment Booking</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M4 3h16a1 1 0 0 1 1 1v16a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1zm3 14h2v-5H7v5zm4 0h2V7h-2v10zm4 0h2v-3h-2v3z"/>
                    </svg>
                </a>

                <a href="{{ route('admin.bookings.index', ['status' => 'FULLY_PAID']) }}" style="background-color: #539de0;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['full_payment_bookings']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Full Payment Booking</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M3 3v18h18v-2H5V3H3zm16.3 5.3-4.6 4.6-3-3L6.3 15.3l1.4 1.4 4-4 3 3 6-6-1.4-1.4z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.accounts.transaction-report') }}" style="background-color: #e8a838;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl font-bold leading-tight">{{ number_format($stats['total_revenue_collected'], 2) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Revenue Collected</div>
                    </div>
                    <span class="font-display text-4xl font-bold opacity-90 shrink-0" aria-hidden="true">₹</span>
                </a>
            @endif

            @if ($moduleAccess['associates'])
                <a href="{{ route('admin.associates.index') }}" style="background-color: #df3b85;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['total_associates']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Associates</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['leads'] ?? false)
                <a href="{{ route('admin.leads.index') }}" style="background-color: #3ab54a;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['total_leads']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">CRM Leads &amp; Visits</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.commissions.index') }}" style="background-color: #333333;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-125 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl font-bold leading-tight">{{ number_format($stats['total_commission'], 2) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/90">Total Commission</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>

                <a href="{{ route('admin.accounts.business-report') }}" style="background-color: #539de0;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl font-bold leading-tight">{{ number_format($stats['net_company_profit'], 2) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Net Company Profit</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['projects'])
                <a href="{{ route('admin.plot-management.projects') }}" style="background-color: #df3b85;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['total_projects']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Total Project</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>

                <a href="{{ route('admin.plot-management.availability') }}" style="background-color: #ef5350;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($bookedPlots + $soldPlots) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Booked / Sold Plot</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>

                <a href="{{ route('admin.plot-management.report', ['status' => 'AVAILABLE']) }}" style="background-color: #123c69;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($availPlots) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/90">Vacant Plot</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['users'] ?? false)
                <a href="{{ route('admin.users.index') }}" style="background-color: #3ab54a;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-105 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['total_employees']) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Total Staff</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['bookings'] ?? false)
                <a href="{{ route('admin.bookings.index') }}" style="background-color: #d97706;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['pending_booking_payments_count'] ?? 0) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Pending Booking Payments</div>
                        <div class="mt-0.5 text-[11px] font-semibold text-amber-100">Due: ₹{{ number_format((float) ($stats['pending_booking_balance_total'] ?? 0), 2) }}</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    </svg>
                </a>
            @endif

            @if ($moduleAccess['accounts'] ?? false)
                <a href="{{ route('admin.accounts.closing-generate') }}" style="background-color: #6d28d9;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl sm:text-3xl font-bold leading-tight">{{ number_format($stats['pending_payout_associates_count'] ?? 0) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/95">Pending Payout Associates</div>
                        <div class="mt-0.5 text-[11px] font-semibold text-violet-100">Payable: ₹{{ number_format((float) ($stats['pending_payout_amount'] ?? 0), 2) }}</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif

            {{-- Total TDS card hidden for now
            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.payouts.index', ['tab' => 'deductions']) }}" style="background-color: #152e75;" class="group flex items-center justify-between rounded-xl px-5 py-6 text-white shadow-sm hover:brightness-110 hover:-translate-y-0.5 transition">
                    <div>
                        <div class="font-display text-2xl font-bold leading-tight">{{ number_format($stats['total_tds'], 2) }}</div>
                        <div class="mt-1 text-xs font-medium text-white/90">Total TDS</div>
                    </div>
                    <svg width="40" height="40" viewBox="0 0 24 24" fill="currentColor" class="opacity-90 shrink-0" aria-hidden="true">
                        <path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5s-3 1.34-3 3 1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/>
                    </svg>
                </a>
            @endif
            --}}
        </section>

        {{-- 2. Visual Analytics Charts --}}
        <section class="grid gap-6 lg:grid-cols-12 items-stretch" aria-label="Business Charts">
            @if ($moduleAccess['finance'] || $moduleAccess['sales'])
                <div class="{{ $moduleAccess['projects'] ? 'lg:col-span-7' : 'lg:col-span-12' }} rounded-2xl border border-slate-200 bg-white p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <h2 class="font-display font-bold text-base text-slate-900">6-Month Revenue, Net Profit &amp; Commission Trend</h2>
                            <p class="text-xs text-slate-500">Monthly comparison of customer payment collections, net company profit &amp; associate commissions</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold">
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-emerald-500"></span> Revenue</span>
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-sky-500"></span> Net Profit</span>
                            <span class="inline-flex items-center gap-1.5 text-slate-700"><span class="h-2.5 w-2.5 rounded-xs bg-amber-500"></span> Commission</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-6 gap-2 sm:gap-4 items-end h-52 pt-4 px-1 border-b border-slate-200">
                        @foreach ($monthlySeries as $month)
                            @php
                                $revH = $month['revenue'] > 0 ? max(8, (int) round(($month['revenue'] / $chartScale) * 100)) : 3;
                                $profH = $month['profit'] > 0 ? max(8, (int) round(($month['profit'] / $chartScale) * 100)) : 3;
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
                                        title="Net Profit: ₹{{ number_format($month['profit']) }}"
                                        style="height: {{ $profH }}%"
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
                        <a href="{{ route('admin.accounts.transaction-report') }}" class="rounded-xl bg-emerald-50/70 border border-emerald-200/70 p-3 hover:bg-emerald-100/70 transition">
                            <div class="text-[11px] text-emerald-800 font-semibold">Total Revenue</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_revenue_collected']) }}</div>
                        </a>
                        <a href="{{ route('admin.bookings.report') }}" class="rounded-xl bg-sky-50/70 border border-sky-200/70 p-3 hover:bg-sky-100/70 transition">
                            <div class="text-[11px] text-sky-800 font-semibold">Total Net Sales</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_booking_value'] ?? 0) }}</div>
                        </a>
                        <a href="{{ route('admin.commissions.index') }}" class="rounded-xl bg-amber-50/70 border border-amber-200/70 p-3 hover:bg-amber-100/70 transition">
                            <div class="text-[11px] text-amber-800 font-semibold">Commission Pool</div>
                            <div class="mt-0.5 font-bold text-slate-900">{{ $formatShort($stats['total_commission']) }}</div>
                        </a>
                        <a href="{{ route('admin.accounts.business-report') }}" class="rounded-xl bg-teal-50/70 border border-teal-200/70 p-3 hover:bg-teal-100/70 transition">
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
                                <th scope="col">Rate %</th>
                                <th scope="col">KYC</th>
                                <th scope="col">View</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($recentAssociates as $associate)
                                <tr>
                                    <th scope="row">{{ $associate->associate_code }}</th>
                                    <td data-label="Name">{{ $associate->user?->name }}</td>
                                    <td data-label="Rate %">{{ number_format($associate->effectiveCommissionRate(), 2) }}%</td>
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
