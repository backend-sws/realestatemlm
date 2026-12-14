@extends('layouts.admin')

@section('title', 'Policy & Rank Slabs — ' . config('app.name'))
@section('page-title', 'Company Policy Settings & Rank Slabs')
@section('page-subtitle', 'Versioned policy rules (V1 cap: 18%), qualification period, and live payout gate')

@section('content')
    @php
        $activeTab = in_array(request()->string('tab')->toString(), ['policy', 'slabs', 'ids', 'theme', 'logs'], true)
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
                <a href="{{ route('admin.settings.index', ['tab' => 'ids']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'ids' ? 'bg-orange-100 text-orange-950 border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    ID &amp; Code Series
                </a>
                <a href="{{ route('admin.settings.index', ['tab' => 'theme']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'theme' ? 'bg-orange-100 text-orange-950 border border-orange-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Color Palette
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
                        <p class="text-[11px] text-slate-500 mt-1">Shown on invoices, statements, and headers.</p>
                    </div>

                    <div>
                        <label for="s-email" class="block text-xs font-semibold text-slate-700 mb-1">Company Email</label>
                        <input id="s-email" name="support_email" type="email" value="{{ old('support_email', $settings->support_email) }}" placeholder="info@company.com" class="form-control">
                        <p class="text-[11px] text-slate-500 mt-1">Printed on booking &amp; payment receipts.</p>
                    </div>

                    <div>
                        <label for="s-cap" class="block text-xs font-semibold text-slate-700 mb-1">Max Commission Cap (% — V1 Max 18%) *</label>
                        <input id="s-cap" name="max_commission_cap" type="number" step="0.01" min="1" max="18" value="{{ old('max_commission_cap', $settings->max_commission_cap) }}" required class="form-control">
                        <p class="text-[11px] text-slate-500 mt-1">Total direct + upline commission on any payment cannot exceed this %.</p>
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
                        <p class="text-[11px] text-slate-500 mt-1">Time window for counting Self &amp; Group Business (Lifetime = cumulative).</p>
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
                        <p class="text-[11px] text-slate-500 mt-1">Controls if Self Target is required for Rank Upgrade, Reward Claim, or Both.</p>
                    </div>

                    <div>
                        <label for="s-cycle" class="block text-xs font-semibold text-slate-700 mb-1">Payout Cycle *</label>
                        <select id="s-cycle" name="payout_cycle" class="form-control" required>
                            <option value="MONTHLY" @selected(old('payout_cycle', $settings->payout_cycle) === 'MONTHLY')>Monthly Batch</option>
                            <option value="MANUAL" @selected(old('payout_cycle', $settings->payout_cycle) === 'MANUAL')>Manual Release</option>
                        </select>
                        <p class="text-[11px] text-slate-500 mt-1">Monthly batch schedule or manual payout generation by Finance.</p>
                    </div>

                    <div>
                        <label for="s-min" class="block text-xs font-semibold text-slate-700 mb-1">Min Payout Threshold (₹) *</label>
                        <input id="s-min" name="min_payout_threshold" type="number" step="0.01" min="0" value="{{ old('min_payout_threshold', $settings->min_payout_threshold) }}" required class="form-control">
                        <p class="text-[11px] text-slate-500 mt-1">Amounts below this threshold roll into Carry Forward for next batch.</p>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1">
                        <label for="s-entry" class="flex items-center gap-2.5 text-xs font-semibold text-slate-800 cursor-pointer">
                            <input id="s-entry" name="entry_rank_enabled" type="checkbox" value="1" @checked(old('entry_rank_enabled', $settings->entry_rank_enabled)) class="h-4 w-4 accent-emerald-800">
                            <span>Approve Entry 5% Rule (Active KYC Associates)</span>
                        </label>
                        <p class="text-[11px] text-slate-500 pl-6">Allows active KYC-verified Rank 1 associates to earn 5% direct commission.</p>
                    </div>

                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3 space-y-1 sm:col-span-2">
                        <label for="s-live" class="flex items-center gap-2.5 text-xs font-semibold text-emerald-950 cursor-pointer">
                            <input id="s-live" name="live_payout_enabled" type="checkbox" value="1" @checked(old('live_payout_enabled', $settings->live_payout_enabled)) class="h-4 w-4 accent-emerald-800">
                            <span>Enable Live Payouts (Master Switch)</span>
                        </label>
                        <p class="text-[11px] text-emerald-800 pl-6">Keep checked so commissions become Eligible and Finance can approve &amp; release payouts.</p>
                    </div>

                    <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3 space-y-1 sm:col-span-2 lg:col-span-3">
                        <label for="s-legacy-fields" class="flex items-center gap-2.5 text-xs font-semibold text-amber-950 cursor-pointer">
                            <input id="s-legacy-fields" name="show_legacy_business_fields" type="checkbox" value="1" @checked(old('show_legacy_business_fields', $settings->show_legacy_business_fields ?? true)) class="h-4 w-4 accent-amber-700">
                            <span>Show Prior Company Opening Business Fields on Add / Edit Associate</span>
                        </label>
                        <p class="text-[11px] text-amber-800 pl-6">Uncheck and save once migrated associates are entered to hide &amp; lock Prior Self/Team Business and Rewards Start Rank fields.</p>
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

            {{-- Company Bank Accounts --}}
            @php
                $savedBanks = is_array($settings->bank_accounts) && count($settings->bank_accounts) > 0
                    ? $settings->bank_accounts
                    : [['bank_name' => '', 'account_holder' => '', 'account_number' => '', 'ifsc_code' => '', 'branch_name' => '']];
            @endphp
            <section class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900">Company Bank Accounts</h3>
                        <p class="text-xs text-slate-600">Yahan jo bank accounts add karenge wahi <strong>New Booking → Select Bank</strong> dropdown me show honge.</p>
                    </div>
                    <button type="button" id="add-company-bank-btn" class="btn-secondary btn-sm">+ Add Bank Account</button>
                </div>

                <form method="POST" action="{{ route('admin.settings.bank-accounts.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <div id="company-banks-container" class="space-y-3">
                        @foreach ($savedBanks as $bIdx => $bank)
                            <div class="company-bank-row grid gap-3 sm:grid-cols-6 items-end rounded-xl border border-slate-200 bg-slate-50/60 p-3">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Bank Name *</label>
                                    <input type="text" name="banks[{{ $bIdx }}][bank_name]" value="{{ $bank['bank_name'] ?? '' }}" placeholder="e.g. HDFC Bank" class="form-control text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Number</label>
                                    <input type="text" name="banks[{{ $bIdx }}][account_number]" value="{{ $bank['account_number'] ?? '' }}" placeholder="e.g. 502000123456" class="form-control text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">IFSC Code</label>
                                    <input type="text" name="banks[{{ $bIdx }}][ifsc_code]" value="{{ $bank['ifsc_code'] ?? '' }}" placeholder="e.g. HDFC0001234" class="form-control text-xs uppercase font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Holder</label>
                                    <input type="text" name="banks[{{ $bIdx }}][account_holder]" value="{{ $bank['account_holder'] ?? '' }}" placeholder="Company Name" class="form-control text-xs">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Branch</label>
                                    <input type="text" name="banks[{{ $bIdx }}][branch_name]" value="{{ $bank['branch_name'] ?? '' }}" placeholder="e.g. Patna Main" class="form-control text-xs">
                                </div>
                                <div>
                                    <button type="button" onclick="if (document.querySelectorAll('.company-bank-row').length > 1) { this.closest('.company-bank-row').remove(); } else { this.closest('.company-bank-row').querySelectorAll('input').forEach(i => i.value = ''); }" class="btn-danger btn-sm w-full">Remove</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Save Bank Accounts</button>
                    </div>
                </form>
            </section>
            <script>
                (function () {
                    const addBtn = document.getElementById('add-company-bank-btn');
                    const container = document.getElementById('company-banks-container');
                    if (!addBtn || !container) return;
                    let idx = container.querySelectorAll('.company-bank-row').length;
                    addBtn.addEventListener('click', function () {
                        const row = document.createElement('div');
                        row.className = 'company-bank-row grid gap-3 sm:grid-cols-6 items-end rounded-xl border border-slate-200 bg-slate-50/60 p-3';
                        row.innerHTML =
                            '<div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Bank Name *</label><input type="text" name="banks[' + idx + '][bank_name]" placeholder="e.g. SBI" class="form-control text-xs"></div>' +
                            '<div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Number</label><input type="text" name="banks[' + idx + '][account_number]" placeholder="Account No" class="form-control text-xs font-mono"></div>' +
                            '<div><label class="block text-[11px] font-semibold text-slate-600 mb-1">IFSC Code</label><input type="text" name="banks[' + idx + '][ifsc_code]" placeholder="IFSC" class="form-control text-xs uppercase font-mono"></div>' +
                            '<div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Account Holder</label><input type="text" name="banks[' + idx + '][account_holder]" placeholder="Company Name" class="form-control text-xs"></div>' +
                            '<div><label class="block text-[11px] font-semibold text-slate-600 mb-1">Branch</label><input type="text" name="banks[' + idx + '][branch_name]" placeholder="Branch" class="form-control text-xs"></div>' +
                            '<div><button type="button" onclick="this.closest(\'.company-bank-row\').remove()" class="btn-danger btn-sm w-full">Remove</button></div>';
                        container.appendChild(row);
                        idx++;
                    });
                })();
            </script>
        @endif

        @if ($activeTab === 'slabs')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Rank Slabs (Policy v{{ $settings->policy_version }})</h2>
                        <p class="text-xs text-slate-600">Non-overlapping business ranges with a maximum commission cap of 18%.</p>
                    </div>
                </div>

                <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3 text-xs text-amber-950">
                    <strong>How Active Slab works:</strong> New slabs start as <strong>Draft</strong> (unchecked). Tick <strong>Active Slab</strong> and click <strong>Save</strong> to enable a slab for live rank upgrades &amp; commissions, or use <strong>Publish Policy v{{ $settings->policy_version + 1 }}</strong> on the Policy tab to activate all slabs at once.
                </div>

                <div class="space-y-3">
                    @foreach ($rankSlabs as $slab)
                        <form method="POST" action="{{ route('admin.settings.slabs.update', $slab) }}" class="rounded-xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="redirect_tab" value="slabs">

                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200/80 pb-2.5">
                                <div class="flex items-center gap-2">
                                    <span class="rounded-md bg-[#034F2F] px-2.5 py-0.5 text-[11px] font-bold text-white">Rank {{ $slab->rank_level }}</span>
                                    <span class="text-xs font-bold text-slate-800">{{ $slab->name }}</span>
                                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $slab->enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $slab->enabled ? 'ACTIVE' : 'DRAFT' }}
                                    </span>
                                </div>
                                <label class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-emerald-900 cursor-pointer">
                                    <input type="checkbox" name="enabled" value="1" @checked($slab->enabled) class="h-3.5 w-3.5 accent-emerald-700">
                                    <span>Active Slab</span>
                                </label>
                            </div>

                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-8 items-end">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Rank Name *</label>
                                    <input name="name" type="text" value="{{ $slab->name }}" required class="form-control">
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
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Audit Reason *</label>
                                    <input name="reason" type="text" required placeholder="Reason for update" class="form-control">
                                </div>
                                <div>
                                    <button type="submit" class="btn-primary w-full">Save</button>
                                </div>
                            </div>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif

        @if ($activeTab === 'ids')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">ID &amp; Code Series Configuration</h2>
                    <p class="text-xs text-slate-600">Configure custom prefixes, generation order (Sequential vs Random), starting sequence numbers, and zero-padding for all generated IDs.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.id-formats.update') }}" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div class="overflow-x-auto border border-slate-200 rounded-xl">
                        <table class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-600">
                                <tr>
                                    <th class="px-4 py-3">ID Type</th>
                                    <th class="px-4 py-3">Prefix</th>
                                    <th class="px-4 py-3">Generation Order</th>
                                    <th class="px-4 py-3">Next / Starting No.</th>
                                    <th class="px-4 py-3">Digits (Padding)</th>
                                    <th class="px-4 py-3">Next Preview</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white">
                                @foreach ($idFormats as $key => $fmt)
                                    @php
                                        $preview = $fmt['prefix'] . str_pad((string) $fmt['next_number'], (int) $fmt['padding'], '0', STR_PAD_LEFT);
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-900">{{ $fmt['label'] }}</td>
                                        <td class="px-4 py-3">
                                            <input type="text" name="formats[{{ $key }}][prefix]" value="{{ old("formats.{$key}.prefix", $fmt['prefix']) }}" required maxlength="20" class="form-control font-mono w-32">
                                        </td>
                                        <td class="px-4 py-3">
                                            <select name="formats[{{ $key }}][mode]" class="form-control w-40">
                                                <option value="sequential" @selected(old("formats.{$key}.mode", $fmt['mode']) === 'sequential')>Sequential (1001, 1002...)</option>
                                                <option value="random" @selected(old("formats.{$key}.mode", $fmt['mode']) === 'random')>Random Digits</option>
                                            </select>
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" name="formats[{{ $key }}][next_number]" value="{{ old("formats.{$key}.next_number", $fmt['next_number']) }}" required min="1" class="form-control font-mono w-28">
                                        </td>
                                        <td class="px-4 py-3">
                                            <input type="number" name="formats[{{ $key }}][padding]" value="{{ old("formats.{$key}.padding", $fmt['padding']) }}" required min="1" max="10" class="form-control font-mono w-20">
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-block rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1 font-mono font-bold text-emerald-900">{{ $preview }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-wrap items-end justify-between gap-4 pt-2">
                        <div class="flex-1 min-w-[260px]">
                            <label for="id-formats-reason" class="block text-xs font-semibold text-slate-700 mb-1">Audit Reason for Change *</label>
                            <input id="id-formats-reason" name="reason" type="text" required minlength="5" placeholder="e.g. Set custom RSC prefix and sequential Associate IDs" class="form-control">
                        </div>
                        <button type="submit" class="btn-primary">Save ID &amp; Code Formats</button>
                    </div>
                </form>
            </section>
        @endif

        @if ($activeTab === 'theme')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Panel Sidebar Color Palette</h2>
                    <p class="text-xs text-slate-600">Pick a curated color palette or choose custom colors for the Admin, Associate, and Customer portal sidebars.</p>
                </div>

                <form method="POST" action="{{ route('admin.settings.theme.update') }}" class="space-y-6" id="sidebar-theme-form">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="preset" id="theme-preset-input" value="{{ $sidebarTheme['preset'] }}">

                    <div>
                        <div class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Quick Color Palettes</div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($sidebarPresets as $key => $preset)
                                @php $isSelected = $sidebarTheme['preset'] === $key; @endphp
                                <button
                                    type="button"
                                    onclick="applyThemePreset('{{ $key }}', '{{ $preset['bg_start'] }}', '{{ $preset['bg_end'] }}', '{{ $preset['accent'] }}', '{{ $preset['text_mode'] }}')"
                                    class="rounded-xl border p-3.5 text-left transition cursor-pointer flex items-center justify-between gap-3 {{ $isSelected ? 'border-emerald-500 ring-2 ring-emerald-200 bg-emerald-50/40' : 'border-slate-200 hover:border-slate-300 bg-white' }}"
                                >
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="h-10 w-10 rounded-lg border border-slate-200 shrink-0 shadow-2xs" style="background: linear-gradient(135deg, {{ $preset['bg_start'] }} 0%, {{ $preset['bg_end'] }} 100%);"></span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-slate-900 truncate">{{ $preset['name'] }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $preset['text_mode'] === 'light' ? 'Light Sidebar' : 'Rich Colored Sidebar' }}</div>
                                        </div>
                                    </div>
                                    <span class="h-4 w-4 rounded-full border border-white shadow-xs shrink-0" style="background-color: {{ $preset['accent'] }};"></span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div>
                            <label for="theme-bg-start" class="block text-xs font-semibold text-slate-700 mb-1">Top Color</label>
                            <input id="theme-bg-start" name="bg_start" type="color" value="{{ old('bg_start', $sidebarTheme['bg_start']) }}" class="h-10 w-full rounded-lg border border-slate-300 bg-white p-1 cursor-pointer">
                        </div>
                        <div>
                            <label for="theme-bg-end" class="block text-xs font-semibold text-slate-700 mb-1">Bottom Color</label>
                            <input id="theme-bg-end" name="bg_end" type="color" value="{{ old('bg_end', $sidebarTheme['bg_end']) }}" class="h-10 w-full rounded-lg border border-slate-300 bg-white p-1 cursor-pointer">
                        </div>
                        <div>
                            <label for="theme-accent" class="block text-xs font-semibold text-slate-700 mb-1">Active Accent Color</label>
                            <input id="theme-accent" name="accent" type="color" value="{{ old('accent', $sidebarTheme['accent']) }}" class="h-10 w-full rounded-lg border border-slate-300 bg-white p-1 cursor-pointer">
                        </div>
                        <div>
                            <label for="theme-text-mode" class="block text-xs font-semibold text-slate-700 mb-1">Text Contrast Mode</label>
                            <select id="theme-text-mode" name="text_mode" class="form-control">
                                <option value="dark" @selected(old('text_mode', $sidebarTheme['text_mode']) === 'dark')>Light Text (Colored Sidebar)</option>
                                <option value="light" @selected(old('text_mode', $sidebarTheme['text_mode']) === 'light')>Dark Text (Light Sidebar)</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Save Color Palette</button>
                    </div>
                </form>

                <script>
                    function applyThemePreset(key, bgStart, bgEnd, accent, textMode) {
                        document.getElementById('theme-preset-input').value = key;
                        document.getElementById('theme-bg-start').value = bgStart;
                        document.getElementById('theme-bg-end').value = bgEnd;
                        document.getElementById('theme-accent').value = accent;
                        document.getElementById('theme-text-mode').value = textMode;
                        document.getElementById('sidebar-theme-form').submit();
                    }
                </script>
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
