@extends('layouts.admin')

@section('title', 'Commissions & Volume — ' . config('app.name'))
@section('page-title', 'Differential Commission Engine & Business Volume')
@section('page-subtitle', 'Cleared-brokerage chain calculation (max 18% cap), approvals, and Self vs Group Business ledgers')

@section('content')
    <div class="space-y-5 w-full">
        {{-- Top Sub-Page Tabs + Policy Status --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Commission Sections">
                <a href="{{ route('admin.commissions.index', ['tab' => 'preview']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'preview' ? 'bg-amber-100 text-amber-950 border border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Chain Preview ({{ $eligibleBookings->count() }} Eligible)
                </a>
                <a href="{{ route('admin.commissions.index', ['tab' => 'ledger']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'ledger' ? 'bg-amber-100 text-amber-950 border border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Commission Ledger ({{ $ledgers->total() }})
                </a>
                <a href="{{ route('admin.commissions.index', ['tab' => 'volume']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'volume' ? 'bg-amber-100 text-amber-950 border border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Self &amp; Group Volume ({{ $volumeLedgers->total() }})
                </a>
            </nav>

            <div class="flex items-center gap-2">
                @if (! ($settings?->live_payout_enabled ?? false))
                    <a href="{{ route('admin.settings.index', ['tab' => 'policy']) }}" class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-[11px] font-bold text-amber-900 hover:bg-amber-100">
                        Pending Owner Setup • Preview &amp; Holding Mode
                    </a>
                @else
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold text-emerald-900">
                        LIVE PAYOUTS ENABLED (Policy v{{ $settings?->policy_version ?? 1 }})
                    </span>
                @endif
            </div>
        </div>

        {{-- TAB 1: DIFFERENTIAL COMMISSION CHAIN PREVIEW --}}
        @if ($activeTab === 'preview')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-end justify-between gap-4 border-b border-slate-100 pb-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Differential Payout Preview</h2>
                        <p class="text-xs text-slate-600">Select an eligible booking to inspect direct + upline chain spread on cleared brokerage (capped at {{ number_format((float) ($settings?->max_commission_cap ?? 18), 0) }}%).</p>
                    </div>

                    <form method="GET" action="{{ route('admin.commissions.index') }}" class="flex flex-wrap items-end gap-2">
                        <input type="hidden" name="tab" value="preview">
                        <div class="w-full sm:w-auto sm:min-w-[260px]">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Eligible Booking</label>
                            <select name="booking_id" class="form-control">
                                @forelse ($eligibleBookings as $eb)
                                    <option value="{{ $eb->id }}" @selected($selectedBooking?->id === $eb->id)>
                                        {{ $eb->booking_number }} — {{ $eb->plot?->plot_number }} (Brokerage ₹{{ number_format($eb->totalClearedBrokerage()) }})
                                    </option>
                                @empty
                                    <option value="">No commission-eligible bookings yet</option>
                                @endforelse
                            </select>
                        </div>
                        <button type="submit" class="btn-secondary">Load Preview</button>
                    </form>
                </div>

                @if ($preview !== null && $selectedBooking !== null)
                    <div class="grid gap-3 sm:grid-cols-4">
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Cleared Brokerage Base</div>
                            <div class="mt-1 text-xl font-bold text-slate-900">₹{{ number_format($preview['commission_base'], 2) }}</div>
                        </div>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Total Chain Payout</div>
                            <div class="mt-1 text-xl font-bold text-emerald-950">₹{{ number_format($preview['total_payout'], 2) }}</div>
                            <div class="text-[11px] text-emerald-700">Max Cap ({{ $preview['effective_cap'] }}%): ₹{{ number_format($preview['max_chain_payout'], 2) }}</div>
                        </div>
                        <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-sky-800">Company Retained</div>
                            <div class="mt-1 text-xl font-bold text-sky-950">₹{{ number_format($preview['company_retained'], 2) }}</div>
                        </div>
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-4 flex flex-col justify-between">
                            <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">Slab Mode</div>
                            <div class="text-xs font-bold text-amber-950 mt-1">
                                {{ $preview['using_draft_slabs'] ? 'DRAFT RSC Slabs Preview' : 'Enabled Policy v' . $preview['settings']->policy_version }}
                            </div>
                            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
                                <form method="POST" action="{{ route('admin.commissions.generate', $selectedBooking) }}" class="mt-2">
                                    @csrf
                                    <input type="hidden" name="redirect_tab" value="ledger">
                                    <button type="submit" class="btn-primary btn-sm w-full justify-center">
                                        Generate Ledger Entries →
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <x-ui.table id="commission-preview-table" :caption="'Differential Chain Breakdown — ' . $selectedBooking->booking_number">
                        <thead>
                            <tr>
                                <th scope="col">Chain Level</th>
                                <th scope="col">Associate</th>
                                <th scope="col">Income Type</th>
                                <th scope="col">Rank Rate</th>
                                <th scope="col">Allocated Below</th>
                                <th scope="col">Differential %</th>
                                <th scope="col">Payout (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($preview['lines'] as $line)
                                <tr>
                                    <th scope="row">{{ $line['upline_depth'] === 0 ? 'Direct Seller' : 'Upline ' . $line['upline_depth'] }}</th>
                                    <td data-label="Associate">
                                        <div class="font-semibold text-slate-900">{{ $line['associate_code'] }}</div>
                                        <div class="text-xs text-slate-500">{{ $line['associate_name'] }}</div>
                                    </td>
                                    <td data-label="Type">{{ $line['income_type']->label() }}</td>
                                    <td data-label="Rank">{{ $line['rank_name'] }} ({{ $line['rank_snapshot_rate'] }}%)</td>
                                    <td data-label="Below">{{ $line['allocated_rate_below'] }}%</td>
                                    <td data-label="Differential" class="font-semibold">{{ $line['differential_rate'] }}%</td>
                                    <td data-label="Payout" class="font-bold {{ $line['amount'] > 0 ? 'text-emerald-800' : 'text-slate-400' }}">
                                        ₹{{ number_format($line['amount'], 2) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-ui.table>
                @else
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center text-sm text-slate-500">
                        No commission-eligible booking available yet. Verify full customer payment, sale verification, and cleared brokerage receipt first.
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 2: COMMISSION LEDGER & APPROVAL QUEUE --}}
        @if ($activeTab === 'ledger')
            <search class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <form method="GET" action="{{ route('admin.commissions.index') }}" class="grid gap-3 sm:grid-cols-3 items-end">
                    <input type="hidden" name="tab" value="ledger">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Search Booking / Associate / Key</label>
                        <input type="search" name="search" value="{{ $search }}" placeholder="BK-2026..., RE-1001..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Ledger Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach ($commissionStatuses as $cs)
                                <option value="{{ $cs->value }}" @selected($statusFilter === $cs->value)>{{ $cs->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.commissions.index', ['tab' => 'ledger']) }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            <section class="space-y-4">
                <x-ui.table id="commission-ledger-table" :caption="'Commission Ledger Entries (' . $ledgers->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">ID / Key</th>
                            <th scope="col">Booking &amp; Associate</th>
                            <th scope="col">Type &amp; Rank</th>
                            <th scope="col">Rate Breakdown</th>
                            <th scope="col">Amount (₹)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Finance Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ledgers as $entry)
                            <tr>
                                <th scope="row">
                                    <div>#{{ $entry->id }}</div>
                                    <div class="text-[10px] font-mono text-slate-500">{{ $entry->idempotency_key }}</div>
                                </th>
                                <td data-label="Booking & Associate">
                                    <div class="font-semibold text-slate-900">{{ $entry->associate?->associate_code }} — {{ $entry->associate?->user?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $entry->booking?->booking_number }} • Policy v{{ $entry->policy_version }}</div>
                                </td>
                                <td data-label="Type & Rank">
                                    <div>{{ $entry->income_type->label() }}</div>
                                    <div class="text-xs text-slate-500">{{ $entry->rank_name }} ({{ $entry->rank_snapshot_rate }}%)</div>
                                </td>
                                <td data-label="Breakdown" class="text-xs">
                                    <div>{{ $entry->differential_rate }}% of ₹{{ number_format((float) $entry->commission_base) }}</div>
                                    <div class="text-[11px] text-slate-500">Below: {{ $entry->allocated_rate_below }}%</div>
                                </td>
                                <td data-label="Amount" class="font-bold text-emerald-900">₹{{ number_format((float) $entry->amount, 2) }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $entry->status === \App\Enums\CommissionStatus::Approved ? 'bg-emerald-100 text-emerald-900' : ($entry->status === \App\Enums\CommissionStatus::OnHold ? 'bg-rose-100 text-rose-900' : 'bg-amber-50 text-amber-900') }}">
                                        {{ $entry->status->label() }}
                                    </span>
                                </td>
                                <td data-label="Action">
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin) && in_array($entry->status, [\App\Enums\CommissionStatus::Pending, \App\Enums\CommissionStatus::Eligible, \App\Enums\CommissionStatus::OnHold], true))
                                        <form method="POST" action="{{ route('admin.commissions.decide', $entry) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="ledger">
                                            <select name="decision" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                                <option value="APPROVE">APPROVE</option>
                                                <option value="HOLD">HOLD</option>
                                            </select>
                                            <input type="text" name="reason" required placeholder="Audit reason" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-28">
                                            <button type="submit" class="btn-primary btn-sm">Apply</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-500">{{ $entry->decision_reason ?? '—' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-500 py-8">No commission ledger entries generated yet. Preview an eligible booking and click <strong>Generate Ledger Entries</strong>.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($ledgers->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                        {{ $ledgers->appends(['tab' => 'ledger'])->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 3: BUSINESS VOLUME LEDGER (SELF vs GROUP) --}}
        @if ($activeTab === 'volume')
            <section class="space-y-4">
                <x-ui.table id="business-volume-table" :caption="'Self & Group Business Volume Ledger (' . $volumeLedgers->total() . ' entries)'">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Associate</th>
                            <th scope="col">Booking</th>
                            <th scope="col">Self Business Δ (₹)</th>
                            <th scope="col">Group Business Δ (₹)</th>
                            <th scope="col">Period / Type</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($volumeLedgers as $row)
                            <tr>
                                <th scope="row">#{{ $row->id }}</th>
                                <td data-label="Associate">{{ $row->associate?->associate_code }} — {{ $row->associate?->user?->name }}</td>
                                <td data-label="Booking">{{ $row->booking?->booking_number }} ({{ $row->booking?->plot?->plot_number }})</td>
                                <td data-label="Self" class="font-semibold text-emerald-800">₹{{ number_format((float) $row->self_business_delta, 2) }}</td>
                                <td data-label="Group" class="font-semibold text-sky-800">₹{{ number_format((float) $row->group_business_delta, 2) }}</td>
                                <td data-label="Period">{{ $row->period_key }} • {{ $row->entry_type }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-8">No business volume credits posted yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($volumeLedgers->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                        {{ $volumeLedgers->appends(['tab' => 'volume'])->links() }}
                    </div>
                @endif
            </section>
        @endif
    </div>
@endsection
