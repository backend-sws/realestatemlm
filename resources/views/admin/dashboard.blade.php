@extends('layouts.admin')

@section('title', 'Admin Dashboard — ' . config('app.name'))
@section('page-title', $viewer->role->label() . ' Dashboard')
@section('page-subtitle', 'Real-time overview across Projects, Sales, Associates, Commission Governance & Audit')

@section('content')
    <div class="space-y-8">
        {{-- Policy Safety Banner --}}
        @if ($configurationStatus !== 'CONFIGURED_LIVE')
            <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-900">
                        Safety Gate Active: {{ $configurationStatus }}
                    </div>
                    <p class="text-sm text-amber-900">
                        Live commission payouts are disabled until all Section 14 Owner Policy Decisions (Qualification Period, Self Target Mode, Sale Eligibility &amp; TDS Rules) are confirmed.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('admin.landing-cms.index') }}" class="rounded-xl border border-amber-800/30 bg-white px-4 py-2 text-xs font-bold text-amber-950 hover:bg-amber-100">
                        Manage Landing CMS
                    </a>
                    <a href="{{ route('admin.settings.index') }}" class="rounded-xl bg-amber-900 px-4 py-2 text-xs font-bold text-white hover:bg-amber-950">
                        Configure Policy &amp; Slabs
                    </a>
                </div>
            </div>
        @endif

        {{-- Primary KPI Cards --}}
        <section class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4" aria-label="Key Performance Indicators">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Associates Network</div>
                <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['total_associates'] }}</div>
                <div class="mt-2 text-xs text-slate-600">
                    <span class="font-semibold text-emerald-700">{{ $stats['active_associates'] }} Active</span>
                    <span class="mx-1">•</span>
                    <span class="font-semibold text-amber-700">{{ $stats['pending_kyc'] }} KYC Pending</span>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Projects &amp; Plots</div>
                <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['total_projects'] }} / {{ $stats['total_plots'] }}</div>
                <div class="mt-2 text-xs text-slate-600">Project Manager inventory activates in Phase 2</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Leads &amp; Bookings</div>
                <div class="mt-2 text-3xl font-extrabold text-slate-900">{{ $stats['total_leads'] }} / {{ $stats['total_bookings'] }}</div>
                <div class="mt-2 text-xs text-slate-600">Sales CRM &amp; double-booking lock in Phase 2</div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-slate-500">Commission Cap (V1)</div>
                <div class="mt-2 text-3xl font-extrabold text-emerald-800">{{ number_format((float) ($settings?->max_commission_cap ?? 18), 0) }}%</div>
                <div class="mt-2 text-xs text-slate-600">Policy v{{ $settings?->policy_version ?? 1 }} • Staff Users: {{ $stats['staff_users'] }}</div>
            </div>
        </section>

        {{-- Unified Role Module Workspaces --}}
        <section class="grid gap-5 md:grid-cols-3" aria-label="Role Module Workspaces">
            @if ($moduleAccess['projects'])
                <article id="projects-module" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Project Manager</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Phase 2</span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900">Projects &amp; Plot Inventory</h2>
                    <p class="text-sm text-slate-600">
                        Manage RERA details, plot sizes, base prices, price-change history, time-limited holds, and concurrency-locked bookings.
                    </p>
                </article>
            @endif

            @if ($moduleAccess['sales'])
                <article id="sales-module" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Sales Admin</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Phase 2</span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900">Leads, Visits &amp; Bookings</h2>
                    <p class="text-sm text-slate-600">
                        Normalized duplicate lead detection, admin attribution resolution, site visit outcomes, discount approval, and sale verification.
                    </p>
                </article>
            @endif

            @if ($moduleAccess['finance'])
                <article id="finance-module" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">Finance Admin</span>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Phase 3–4</span>
                    </div>
                    <h2 class="text-lg font-bold text-slate-900">Brokerage &amp; Payout Ledger</h2>
                    <p class="text-sm text-slate-600">
                        Confirm cleared brokerage receipts, preview differential commissions (up to 18%), configure TDS, approve payouts, and post reversals.
                    </p>
                </article>
            @endif
        </section>

        {{-- Owner Configuration Checklist (Section 14) --}}
        @if ($moduleAccess['settings'])
            <section id="owner-config-section" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-slate-900">Owner Configuration Checklist (Required Before Live Payout)</h2>
                        <p class="text-xs text-slate-600">All policy items remain guarded until Super Admin sign-off.</p>
                    </div>
                    <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">{{ $configurationStatus }}</span>
                </div>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($ownerChecklist as $item)
                        <div class="rounded-xl border {{ $item['ready'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-amber-200 bg-amber-50/50' }} p-4">
                            <div class="text-xs font-semibold text-slate-600">{{ $item['label'] }}</div>
                            <div class="mt-1 text-sm font-bold {{ $item['ready'] ? 'text-emerald-900' : 'text-amber-900' }}">
                                {{ $item['value'] }}
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Recent Associates & Draft Rank Slabs --}}
        @if ($moduleAccess['associates'])
            <section id="associates-section">
                <x-ui.table id="recent-associates-table" caption="Registered Associates & KYC Status">
                    <thead>
                        <tr>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Referral Code</th>
                            <th scope="col">Sponsor</th>
                            <th scope="col">KYC Status</th>
                            <th scope="col">Account Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAssociates as $associate)
                            <tr>
                                <th scope="row">{{ $associate->associate_code }}</th>
                                <td data-label="Name">{{ $associate->user?->name }}</td>
                                <td data-label="Referral Code"><span class="font-mono text-xs">{{ $associate->referral_code }}</span></td>
                                <td data-label="Sponsor">
                                    {{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}
                                </td>
                                <td data-label="KYC Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $associate->kyc_status->value === 'VERIFIED' ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                        {{ $associate->kyc_status->label() }}
                                    </span>
                                </td>
                                <td data-label="Account Status">{{ $associate->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-6">No associates registered yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        @if ($moduleAccess['settings'])
            <section id="rank-slabs-section">
                <x-ui.table id="admin-rank-slabs-table" caption="Configured Rank Slabs (Policy v{{ $settings?->policy_version ?? 1 }} — DRAFT Reference)">
                    <thead>
                        <tr>
                            <th scope="col">Level</th>
                            <th scope="col">Code / Title</th>
                            <th scope="col">Group Range (₹)</th>
                            <th scope="col">Rate</th>
                            <th scope="col">Self Target (₹)</th>
                            <th scope="col">Reward (Proposed)</th>
                            <th scope="col">State</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rankSlabs as $slab)
                            <tr>
                                <th scope="row">Rank {{ $slab->rank_level }}</th>
                                <td data-label="Code / Title">{{ $slab->rank_code }} — {{ $slab->name }}</td>
                                <td data-label="Group Range">{{ number_format((float) $slab->group_business_min) }} – {{ number_format((float) $slab->group_business_max) }}</td>
                                <td data-label="Rate"><span class="font-bold text-emerald-800">{{ number_format((float) $slab->commission_rate, 0) }}%</span></td>
                                <td data-label="Self Target">{{ number_format((float) $slab->self_business_target) }}</td>
                                <td data-label="Reward">{{ $slab->reward_name }} (₹{{ number_format((float) $slab->reward_value) }})</td>
                                <td data-label="State">
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-900">
                                        {{ $slab->is_draft ? 'DRAFT' : 'APPROVED' }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- Recent Audit Trail --}}
        @if ($moduleAccess['audit'])
            <section id="audit-section">
                <x-ui.table id="recent-audit-table" caption="Recent Security & Governance Audit Trail">
                    <thead>
                        <tr>
                            <th scope="col">Timestamp</th>
                            <th scope="col">Action</th>
                            <th scope="col">Actor</th>
                            <th scope="col">Entity</th>
                            <th scope="col">Reason / Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($recentAudits as $audit)
                            <tr>
                                <th scope="row">{{ $audit->created_at?->format('d M Y H:i') }}</th>
                                <td data-label="Action"><span class="font-mono text-xs font-semibold">{{ $audit->action }}</span></td>
                                <td data-label="Actor">{{ $audit->actor?->name ?? 'System / Guest' }}</td>
                                <td data-label="Entity">{{ class_basename($audit->entity_type) }} #{{ $audit->entity_id }}</td>
                                <td data-label="Reason">{{ $audit->reason ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No audit events recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif
    </div>
@endsection
