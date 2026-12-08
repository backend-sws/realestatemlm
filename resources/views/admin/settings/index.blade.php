@extends('layouts.admin')

@section('title', 'Policy & Rank Slabs — ' . config('app.name'))
@section('page-title', 'Company Policy Settings & Rank Slabs')
@section('page-subtitle', 'Versioned policy rules (V1 cap: 18%), qualification period, and live payout gate')

@section('content')
    @php
        $activeTab = in_array(request()->string('tab')->toString(), ['policy', 'slabs', 'logs'], true)
            ? request()->string('tab')->toString()
            : 'policy';
    @endphp

    <div class="space-y-5 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Governance Tabs">
                <a href="{{ route('admin.settings.index', ['tab' => 'policy']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'policy' ? 'bg-orange-100 text-orange-950 border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Company Policy (v{{ $settings->policy_version }})
                </a>
                <a href="{{ route('admin.settings.index', ['tab' => 'slabs']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'slabs' ? 'bg-orange-100 text-orange-950 border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Rank Slabs ({{ $rankSlabs->count() }})
                </a>
                <a href="{{ route('admin.settings.index', ['tab' => 'logs']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'logs' ? 'bg-orange-100 text-orange-950 border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Activity Logs
                </a>
            </nav>

            <span class="rounded-full px-3 py-1 text-xs font-bold {{ $settings->live_payout_enabled ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                {{ $settings->configurationStatus() }}
            </span>
        </div>

        @if ($activeTab === 'policy')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Owner Policy Configuration (Policy v{{ $settings->policy_version }})</h2>
                        <p class="text-xs text-slate-600">Changes require a documented reason and are saved in Activity Logs.</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('admin.settings.policy.update') }}" class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_tab" value="policy">

                    <div>
                        <label for="s-name" class="block text-xs font-semibold text-slate-700 mb-1">Company Name *</label>
                        <input id="s-name" name="company_name" type="text" value="{{ old('company_name', $settings->company_name) }}" required class="form-control">
                    </div>

                    <div>
                        <label for="s-cap" class="block text-xs font-semibold text-slate-700 mb-1">Max Commission Cap (% — V1 Max 18%) *</label>
                        <input id="s-cap" name="max_commission_cap" type="number" step="0.01" min="1" max="18" value="{{ old('max_commission_cap', $settings->max_commission_cap) }}" required class="form-control">
                    </div>

                    <div>
                        <label for="s-period" class="block text-xs font-semibold text-slate-700 mb-1">Qualification Period</label>
                        <select id="s-period" name="qualification_period" class="form-control">
                            <option value="">-- NEEDS_APPROVAL --</option>
                            @foreach ($qualificationPeriods as $period)
                                <option value="{{ $period->value }}" @selected(old('qualification_period', $settings->qualification_period?->value) === $period->value)>
                                    {{ $period->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="s-mode" class="block text-xs font-semibold text-slate-700 mb-1">Self Business Target Mode</label>
                        <select id="s-mode" name="self_target_mode" class="form-control">
                            <option value="">-- NEEDS_APPROVAL --</option>
                            @foreach ($selfTargetModes as $mode)
                                <option value="{{ $mode->value }}" @selected(old('self_target_mode', $settings->self_target_mode?->value) === $mode->value)>
                                    {{ $mode->label() }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="s-cycle" class="block text-xs font-semibold text-slate-700 mb-1">Payout Cycle *</label>
                        <select id="s-cycle" name="payout_cycle" class="form-control" required>
                            <option value="MONTHLY" @selected(old('payout_cycle', $settings->payout_cycle) === 'MONTHLY')>Monthly Batch</option>
                            <option value="MANUAL" @selected(old('payout_cycle', $settings->payout_cycle) === 'MANUAL')>Manual Release</option>
                        </select>
                    </div>

                    <div>
                        <label for="s-min" class="block text-xs font-semibold text-slate-700 mb-1">Min Payout Threshold (₹) *</label>
                        <input id="s-min" name="min_payout_threshold" type="number" step="0.01" min="0" value="{{ old('min_payout_threshold', $settings->min_payout_threshold) }}" required class="form-control">
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <input id="s-entry" name="entry_rank_enabled" type="checkbox" value="1" @checked(old('entry_rank_enabled', $settings->entry_rank_enabled)) class="h-4 w-4 accent-emerald-800">
                        <label for="s-entry" class="text-xs font-semibold text-slate-800">Approve Entry 5% Rule (Active KYC Associates)</label>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <input id="s-live" name="live_payout_enabled" type="checkbox" value="1" @checked(old('live_payout_enabled', $settings->live_payout_enabled)) class="h-4 w-4 accent-emerald-800">
                        <label for="s-live" class="text-xs font-semibold text-slate-800">Enable Live Payouts (Requires Owner Settings)</label>
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="s-reason" class="block text-xs font-semibold text-slate-700 mb-1">Audit Reason for Policy Update *</label>
                        <input id="s-reason" name="reason" type="text" required placeholder="e.g. Owner sign-off on qualification period and payout threshold" class="form-control">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center gap-4">
                        <button type="submit" class="btn-primary">
                            Save Policy Settings
                        </button>
                    </div>
                </form>

                <div class="pt-4 border-t border-slate-100">
                    <form method="POST" action="{{ route('admin.settings.publish-version') }}" class="flex flex-wrap items-end gap-3">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="policy">
                        <div class="w-full sm:flex-1 sm:min-w-[240px]">
                            <label for="pub-reason" class="block text-xs font-semibold text-slate-700 mb-1">Publish New Policy Version (Applies to Future Sales Only)</label>
                            <input id="pub-reason" name="reason" type="text" required placeholder="Reason for cloning current slabs into Policy v{{ $settings->policy_version + 1 }}" class="form-control">
                        </div>
                        <button type="submit" class="btn-secondary">
                            Publish Policy v{{ $settings->policy_version + 1 }}
                        </button>
                    </form>
                </div>
            </section>
        @endif

        @if ($activeTab === 'slabs')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Rank Slabs (Policy v{{ $settings->policy_version }})</h2>
                    <p class="text-xs text-slate-600">Non-overlapping business ranges with a maximum commission cap of 18%.</p>
                </div>

                <div class="space-y-3">
                    @foreach ($rankSlabs as $slab)
                        <form method="POST" action="{{ route('admin.settings.slabs.update', $slab) }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-8 items-end rounded-xl border border-slate-200 bg-slate-50 p-4">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="redirect_tab" value="slabs">
                            <div>
                                <div class="text-[11px] font-bold text-slate-500">Rank {{ $slab->rank_level }}</div>
                                <input name="name" type="text" value="{{ $slab->name }}" required class="form-control mt-1">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Group Min (₹)</label>
                                <input name="group_business_min" type="number" step="0.01" value="{{ $slab->group_business_min }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Group Max (₹)</label>
                                <input name="group_business_max" type="number" step="0.01" value="{{ $slab->group_business_max }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Rate (% ≤ 18)</label>
                                <input name="commission_rate" type="number" step="0.01" max="18" value="{{ $slab->commission_rate }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Self Target (₹)</label>
                                <input name="self_business_target" type="number" step="0.01" value="{{ $slab->self_business_target }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Reward</label>
                                <input name="reward_name" type="text" value="{{ $slab->reward_name }}" class="form-control">
                                <label class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-800 mt-1.5">
                                    <input type="checkbox" name="enabled" value="1" @checked($slab->enabled) class="h-3.5 w-3.5 accent-emerald-700">
                                    <span>Active Slab</span>
                                </label>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">Audit Reason *</label>
                                <input name="reason" type="text" required placeholder="Reason" class="form-control">
                            </div>
                            <button type="submit" class="btn-primary">
                                Save
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($activeTab === 'logs')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Recent Admin Activity Logs</h2>
                    <p class="text-xs text-slate-600">History of logins, policy changes, KYC views, and key inventory or payout actions.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Date &amp; Time</th>
                                <th class="px-3 py-2">User</th>
                                <th class="px-3 py-2">Action</th>
                                <th class="px-3 py-2">Details / Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($recentAudits as $log)
                                <tr>
                                    <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    <td class="px-3 py-2 font-medium text-slate-900">{{ $log->actor?->name ?? 'System' }}</td>
                                    <td class="px-3 py-2 font-mono text-[11px] text-emerald-800">{{ $log->action }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $log->reason ?: (class_basename((string) $log->entity_type) . ' #' . $log->entity_id) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-3 py-4 text-center text-slate-500">No activity recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
@endsection
