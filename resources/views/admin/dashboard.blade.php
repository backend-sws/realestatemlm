@extends('layouts.admin')

@section('title', $viewer->role->label() . ' Dashboard — ' . config('app.name'))
@section('page-title', $viewer->role->label() . ' Dashboard')

@section('content')
    <div class="space-y-6">
        {{-- Colorful Light Pastel KPI Row --}}
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key Metrics">
            <div class="rounded-2xl border border-emerald-200/80 border-t-4 border-t-emerald-500 bg-gradient-to-br from-white to-emerald-50/40 p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display font-bold uppercase tracking-wider text-emerald-800">Associates</span>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-emerald-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    </span>
                </div>
                <div class="mt-2 font-display font-semibold text-3xl text-slate-900">{{ $stats['total_associates'] }}</div>
                <div class="mt-1.5 text-xs text-slate-600">
                    {{ $stats['active_associates'] }} Active • {{ $stats['pending_kyc'] }} KYC Pending
                </div>
            </div>

            <div class="rounded-2xl border border-sky-200/80 border-t-4 border-t-sky-500 bg-gradient-to-br from-white to-sky-50/40 p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display font-bold uppercase tracking-wider text-sky-800">Projects &amp; Plots</span>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-sky-100 text-sky-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                    </span>
                </div>
                <div class="mt-2 font-display font-semibold text-3xl text-slate-900">{{ $stats['total_projects'] }} / {{ $stats['total_plots'] }}</div>
                <div class="mt-1.5 text-xs text-slate-600">
                    {{ $stats['available_plots'] }} Plots Available
                </div>
            </div>

            <div class="rounded-2xl border border-violet-200/80 border-t-4 border-t-violet-500 bg-gradient-to-br from-white to-violet-50/40 p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display font-bold uppercase tracking-wider text-violet-800">Leads &amp; Bookings</span>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-violet-100 text-violet-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    </span>
                </div>
                <div class="mt-2 font-display font-semibold text-3xl text-slate-900">{{ $stats['total_leads'] }} / {{ $stats['total_bookings'] }}</div>
                <div class="mt-1.5 text-xs text-slate-600">
                    {{ $stats['eligible_bookings'] }} Commission Eligible
                </div>
            </div>

            <div class="rounded-2xl border border-amber-200/80 border-t-4 border-t-amber-500 bg-gradient-to-br from-white to-amber-50/40 p-5 shadow-xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-display font-bold uppercase tracking-wider text-amber-800">Commission Cap</span>
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-amber-100 text-amber-700">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                    </span>
                </div>
                <div class="mt-2 font-display font-semibold text-3xl text-slate-900">{{ number_format((float) ($settings?->max_commission_cap ?? 18), 0) }}%</div>
                <div class="mt-1.5 text-xs text-slate-600">
                    Policy v{{ $settings?->policy_version ?? 1 }} • {{ $configurationStatus }}
                </div>
            </div>
        </section>

        {{-- Colorful Role Workspace Shortcuts --}}
        <section class="grid gap-4 md:grid-cols-3" aria-label="Workspaces">
            @if ($moduleAccess['projects'])
                <a href="{{ route('admin.projects.index') }}" class="group rounded-2xl border border-sky-200/80 bg-white p-5 shadow-xs hover:shadow-md hover:border-sky-300 transition flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-700">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4"/></svg>
                        </span>
                        <div>
                            <div class="text-[10px] font-display font-bold uppercase tracking-wider text-sky-700">Project Manager</div>
                            <div class="font-display font-semibold text-sm text-slate-900">Projects &amp; Plot Inventory</div>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-sky-600 group-hover:translate-x-0.5 transition" aria-hidden="true">→</span>
                </a>
            @endif

            @if ($moduleAccess['sales'])
                <a href="{{ route('admin.leads.index') }}" class="group rounded-2xl border border-violet-200/80 bg-white p-5 shadow-xs hover:shadow-md hover:border-violet-300 transition flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-violet-50 text-violet-700">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                        </span>
                        <div>
                            <div class="text-[10px] font-display font-bold uppercase tracking-wider text-violet-700">Sales Admin</div>
                            <div class="font-display font-semibold text-sm text-slate-900">Leads, Visits &amp; Bookings</div>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-violet-600 group-hover:translate-x-0.5 transition" aria-hidden="true">→</span>
                </a>
            @endif

            @if ($moduleAccess['finance'])
                <a href="{{ route('admin.commissions.index') }}" class="group rounded-2xl border border-amber-200/80 bg-white p-5 shadow-xs hover:shadow-md hover:border-amber-300 transition flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-700">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/></svg>
                        </span>
                        <div>
                            <div class="text-[10px] font-display font-bold uppercase tracking-wider text-amber-700">Finance Admin</div>
                            <div class="font-display font-semibold text-sm text-slate-900">Brokerage &amp; Payout Ledger</div>
                        </div>
                    </div>
                    <span class="text-sm font-bold text-amber-600 group-hover:translate-x-0.5 transition" aria-hidden="true">→</span>
                </a>
            @endif
        </section>

        {{-- Clean 2-Column Executive Split --}}
        <div class="grid gap-6 lg:grid-cols-12 items-start">
            {{-- Recent Associates --}}
            @if ($moduleAccess['associates'])
                <section class="lg:col-span-7">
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

            {{-- Compact Policy Checklist & Recent Audit --}}
            <div class="lg:col-span-5 space-y-6">
                @if ($moduleAccess['settings'])
                    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="font-display font-semibold text-sm text-slate-900">Owner Configuration Checklist</h2>
                            <a href="{{ route('admin.settings.index') }}" class="text-xs font-semibold text-emerald-700 hover:underline">Settings →</a>
                        </div>
                        <ul class="divide-y divide-slate-100 text-xs">
                            @foreach ($ownerChecklist as $item)
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <span class="text-slate-600">{{ $item['label'] }}</span>
                                    <span class="rounded-full px-2 py-0.5 font-semibold {{ $item['ready'] ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                        {{ $item['value'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($moduleAccess['audit'])
                    <section class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-3">
                        <h2 class="font-display font-semibold text-sm text-slate-900 border-b border-slate-100 pb-3">Recent Activity</h2>
                        <ul class="divide-y divide-slate-100 text-xs">
                            @forelse ($recentAudits->take(5) as $audit)
                                <li class="py-2 flex items-center justify-between gap-2">
                                    <span class="font-mono text-slate-700 truncate">{{ $audit->action }}</span>
                                    <span class="text-slate-500 shrink-0">{{ $audit->created_at?->format('d M H:i') }}</span>
                                </li>
                            @empty
                                <li class="py-3 text-slate-500">No activity logged yet.</li>
                            @endforelse
                        </ul>
                    </section>
                @endif
            </div>
        </div>
    </div>
@endsection
