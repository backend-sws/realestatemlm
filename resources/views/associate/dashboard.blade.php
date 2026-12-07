@extends('layouts.app')

@section('title', 'Associate Portal — ' . config('app.name'))

@section('content')
    <div class="w-full max-w-[88rem] mx-auto px-4 sm:px-8 py-6 space-y-6">
        {{-- Top Identity Strip --}}
        <section class="rounded-2xl border border-emerald-200/80 bg-gradient-to-br from-white via-[#FAF9F6] to-emerald-50/40 p-5 sm:p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-emerald-900">
                        Associate Self-Service Portal
                    </span>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                        KYC: {{ $associate->kyc_status->label() }}
                    </span>
                </div>
                <h1 class="mt-2 font-display text-xl sm:text-2xl font-bold text-slate-900">{{ $user->name }}</h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    ID: <strong class="font-mono text-slate-900">{{ $associate->associate_code }}</strong>
                    <span class="mx-2 text-slate-300">|</span>
                    Referral Code: <strong class="font-mono text-emerald-800">{{ $associate->referral_code }}</strong>
                    <span class="mx-2 text-slate-300">|</span>
                    Sponsor: <strong>{{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</strong>
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('associate.dashboard', ['tab' => 'leads']) }}" class="btn-secondary btn-sm">My Leads ({{ $myLeads->count() }})</a>
                <a href="{{ route('associate.dashboard', ['tab' => 'income']) }}" class="btn-primary btn-sm">Income Statement</a>
            </div>
        </section>

        {{-- Portal Tab Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-1.5" aria-label="Associate Portal Sections">
                @php
                    $tabs = [
                        'overview' => 'Overview & Rank',
                        'network' => 'My Team (' . $downlines->count() . ')',
                        'leads' => 'Leads & Sales (' . $myBookings->count() . ')',
                        'income' => 'Commission & Payouts',
                        'rewards' => 'Rewards (' . $rewardCatalog->count() . ')',
                        'support' => 'Announcements & Support',
                    ];
                @endphp
                @foreach ($tabs as $tKey => $tLabel)
                    <a
                        href="{{ route('associate.dashboard', ['tab' => $tKey]) }}"
                        class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === $tKey ? 'bg-emerald-100 text-emerald-950 border border-emerald-200' : 'text-slate-600 hover:bg-slate-100' }}"
                    >
                        {{ $tLabel }}
                    </a>
                @endforeach
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                <button type="button" command="show-modal" commandfor="assoc-lead-modal" class="btn-primary btn-sm">+ Register Client Lead</button>
                <button type="button" command="show-modal" commandfor="assoc-ticket-modal" class="btn-secondary btn-sm">+ Support Ticket</button>
            </div>
        </div>

        {{-- TAB 1: OVERVIEW & RANK PROGRESS --}}
        @if ($activeTab === 'overview')
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-emerald-200/80 bg-white p-5 shadow-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Self Business</div>
                    <div class="mt-2 font-display text-2xl font-bold text-slate-900">₹{{ number_format($selfBusiness) }}</div>
                    <div class="mt-1 text-xs text-slate-500">Verified sales attributed to you</div>
                </div>
                <div class="rounded-2xl border border-sky-200/80 bg-white p-5 shadow-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Group Business</div>
                    <div class="mt-2 font-display text-2xl font-bold text-slate-900">₹{{ number_format($groupBusiness) }}</div>
                    <div class="mt-1 text-xs text-slate-500">Downline volume (own sales excluded)</div>
                </div>
                <div class="rounded-2xl border border-teal-200/80 bg-white p-5 shadow-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Direct + Team Earned</div>
                    <div class="mt-2 font-display text-2xl font-bold text-emerald-800">₹{{ number_format($directIncome + $teamIncome) }}</div>
                    <div class="mt-1 text-xs text-slate-500">Direct ₹{{ number_format($directIncome) }} • Team ₹{{ number_format($teamIncome) }}</div>
                </div>
                <div class="rounded-2xl border border-amber-200/80 bg-white p-5 shadow-xs">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Paid / Pending Payout</div>
                    <div class="mt-2 font-display text-2xl font-bold text-slate-900">₹{{ number_format($paidTotal) }}</div>
                    <div class="mt-1 text-xs text-amber-800">₹{{ number_format($pendingCommission) }} in commission pipeline</div>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-12 items-start">
                {{-- Rank Progress Card --}}
                <section class="lg:col-span-7 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Current Qualified Rank</div>
                            <h2 class="text-lg font-bold text-slate-900">{{ $rankEval['name'] }} ({{ $rankEval['rate'] }}%)</h2>
                        </div>
                        <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-900">
                            Level {{ $rankEval['rank_level'] }}
                        </span>
                    </div>

                    @if ($nextSlab !== null)
                        <div class="space-y-2 pt-2">
                            <div class="flex justify-between text-xs font-semibold text-slate-700">
                                <span>Next Milestone: {{ $nextSlab->name }} ({{ $nextSlab->commission_rate }}%)</span>
                                <span>{{ $progressPercent }}% Group Volume</span>
                            </div>
                            <div class="h-3 w-full rounded-full bg-slate-100 overflow-hidden border border-slate-200">
                                <div style="width: {{ $progressPercent }}%" class="h-full bg-gradient-to-r from-emerald-500 to-teal-600"></div>
                            </div>
                            <div class="flex flex-wrap justify-between gap-2 text-xs text-slate-500">
                                <span>Group Target: ₹{{ number_format((float) $nextSlab->group_business_min) }}</span>
                                <span>Self Target: ₹{{ number_format((float) $nextSlab->self_business_target) }}</span>
                            </div>
                        </div>
                    @else
                        <p class="text-xs font-semibold text-emerald-800">Top V1 rank milestone reached (18% cap)!</p>
                    @endif
                </section>

                {{-- Announcements Feed --}}
                <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-bold text-slate-900">Company Announcements</h2>
                        <a href="{{ route('associate.dashboard', ['tab' => 'support']) }}" class="text-xs font-semibold text-emerald-800 hover:underline">View All →</a>
                    </div>
                    <div class="space-y-2.5">
                        @forelse ($announcements->take(3) as $ann)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-xs text-slate-900">{{ $ann->title }}</span>
                                    <span class="rounded-full bg-white border border-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">{{ $ann->category }}</span>
                                </div>
                                <p class="text-xs text-slate-600 mt-1">{{ $ann->body }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 py-4 text-center">No active announcements right now.</p>
                        @endforelse
                    </div>
                </section>
            </div>
        @endif

        {{-- TAB 2: PRIVACY-SCOPED TEAM NETWORK (A16) --}}
        @if ($activeTab === 'network')
            <section class="space-y-4">
                <x-ui.table id="associate-downline-table" :caption="'My Downline Network (' . $downlines->count() . ' Associates • Privacy Protected)'">
                    <thead>
                        <tr>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Level</th>
                            <th scope="col">Status &amp; KYC</th>
                            <th scope="col">Self Business (₹)</th>
                            <th scope="col">Group Business (₹)</th>
                            <th scope="col">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($downlines as $member)
                            <tr>
                                <th scope="row">{{ $member['associate_code'] }}</th>
                                <td data-label="Name">{{ $member['name'] }}</td>
                                <td data-label="Level">Level {{ $member['depth'] }}</td>
                                <td data-label="KYC">{{ $member['status'] }} • {{ $member['kyc_status'] }}</td>
                                <td data-label="Self">₹{{ number_format($member['self_business']) }}</td>
                                <td data-label="Group">₹{{ number_format($member['group_business']) }}</td>
                                <td data-label="Joined" class="text-xs text-slate-500">{{ $member['joined_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-500 py-8">No downline associates yet. Share your referral code <strong class="font-mono">{{ $associate->referral_code }}</strong> to onboard team members.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 3: MY LEADS, SITE VISITS & SALES --}}
        @if ($activeTab === 'leads')
            <div class="space-y-6">
                <x-ui.table id="my-leads-table" :caption="'My Registered Client Leads (' . $myLeads->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Client Name</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Project</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($myLeads as $lead)
                            <tr>
                                <th scope="row">#{{ $lead->id }}</th>
                                <td data-label="Name">{{ $lead->name }}</td>
                                <td data-label="Mobile" class="font-mono text-xs">{{ $lead->normalized_mobile }}</td>
                                <td data-label="Project">{{ $lead->interestedProject?->name ?? 'Any Project' }}</td>
                                <td data-label="Status">{{ $lead->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No client leads submitted yet. Click <strong>+ Register Client Lead</strong>.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.table id="my-bookings-table" :caption="'My Closed & Active Plot Bookings (' . $myBookings->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Booking No.</th>
                            <th scope="col">Customer / Plot</th>
                            <th scope="col">Net Price (₹)</th>
                            <th scope="col">Registry &amp; Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($myBookings as $booking)
                            <tr>
                                <th scope="row">{{ $booking->booking_number }}</th>
                                <td data-label="Plot">{{ $booking->lead?->name }} — {{ $booking->plot?->project?->project_code }} / {{ $booking->plot?->plot_number }}</td>
                                <td data-label="Price">₹{{ number_format($booking->netPayablePrice()) }}</td>
                                <td data-label="Status">{{ $booking->status->label() }} ({{ $booking->registry_status }})</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-slate-500 py-6">No bookings recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        @endif

        {{-- TAB 4: COMMISSION & PAYOUT STATEMENT --}}
        @if ($activeTab === 'income')
            <div class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Commission Ledger &amp; Payout Statements</h2>
                        <p class="text-xs text-slate-600">All figures derive strictly from cleared company brokerage (never joining fees).</p>
                    </div>
                    <button type="button" data-print-statement class="btn-secondary btn-sm">Print Statement</button>
                </div>

                <x-ui.table id="my-commissions-table" :caption="'Commission Entries (' . $commissionEntries->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Booking</th>
                            <th scope="col">Income Type</th>
                            <th scope="col">Snapshot Rate / Diff</th>
                            <th scope="col">Brokerage Base (₹)</th>
                            <th scope="col">Amount (₹)</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($commissionEntries as $entry)
                            <tr>
                                <th scope="row">{{ $entry->booking?->booking_number }} ({{ $entry->booking?->plot?->plot_number }})</th>
                                <td data-label="Type">{{ $entry->income_type->label() }}</td>
                                <td data-label="Rate">{{ $entry->rank_snapshot_rate }}% (Diff: {{ $entry->differential_rate }}%)</td>
                                <td data-label="Base">₹{{ number_format((float) $entry->commission_base, 2) }}</td>
                                <td data-label="Amount" class="font-bold {{ (float) $entry->amount < 0 ? 'text-rose-700' : 'text-emerald-800' }}">₹{{ number_format((float) $entry->amount, 2) }}</td>
                                <td data-label="Status">{{ $entry->status->label() }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-6">No commission entries earned yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.table id="my-payouts-table" :caption="'Payout Statements (' . $payoutLines->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Batch</th>
                            <th scope="col">Direct + Team + Back</th>
                            <th scope="col">Deductions (TDS / Loan)</th>
                            <th scope="col">Net Payable (₹)</th>
                            <th scope="col">Status / Bank Ref</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($payoutLines as $line)
                            <tr>
                                <th scope="row">{{ $line->batch?->batch_code }}</th>
                                <td data-label="Gross" class="text-xs">₹{{ number_format((float) $line->direct_income, 2) }} + ₹{{ number_format((float) $line->team_income, 2) }} + ₹{{ number_format((float) $line->back_forward, 2) }}</td>
                                <td data-label="Deductions" class="text-xs">₹{{ number_format((float) $line->tds_amount + (float) $line->processing_charge + (float) $line->loan_deduction, 2) }}</td>
                                <td data-label="Payable" class="font-bold text-emerald-900">₹{{ number_format((float) $line->payable_amount, 2) }}</td>
                                <td data-label="Status">{{ $line->paid_status }} {{ $line->bank_reference ? '(' . $line->bank_reference . ')' : '' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No payout batches issued yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        @endif

        {{-- TAB 5: REWARD MILESTONE TRACKER --}}
        @if ($activeTab === 'rewards')
            <section class="space-y-4">
                <x-ui.table id="my-rewards-table" :caption="'Rank Milestone Rewards (Policy v' . ($settings?->policy_version ?? 1) . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Rank</th>
                            <th scope="col">Reward</th>
                            <th scope="col">Group Target (₹)</th>
                            <th scope="col">Self Target (₹)</th>
                            <th scope="col">Status / Claim</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rewardCatalog as $item)
                            <tr>
                                <th scope="row">{{ $item['slab']->name }} ({{ $item['slab']->commission_rate }}%)</th>
                                <td data-label="Reward" class="font-semibold text-slate-900">{{ $item['slab']->reward_name }}</td>
                                <td data-label="Group">
                                    ₹{{ number_format((float) $item['slab']->group_business_min) }}
                                    <span class="text-[11px] {{ $item['meets_group'] ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">({{ $item['meets_group'] ? 'Met' : 'Pending' }})</span>
                                </td>
                                <td data-label="Self">
                                    ₹{{ number_format((float) $item['slab']->self_business_target) }}
                                    <span class="text-[11px] {{ $item['meets_self'] ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">({{ $item['meets_self'] ? 'Met' : 'Pending' }})</span>
                                </td>
                                <td data-label="Action">
                                    @if ($item['can_claim'])
                                        <form method="POST" action="{{ route('associate.rewards.claim', $item['slab']) }}">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Claim Reward</button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $item['status_label'] }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No reward slabs configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 6: ANNOUNCEMENTS & SUPPORT TICKETS --}}
        @if ($activeTab === 'support')
            <div class="grid gap-6 lg:grid-cols-12 items-start">
                <section class="lg:col-span-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
                    <h2 class="text-base font-bold text-slate-900">Announcements Bulletin</h2>
                    <div class="space-y-3">
                        @forelse ($announcements as $ann)
                            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <strong class="text-xs text-slate-900">{{ $ann->title }}</strong>
                                    <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800">{{ $ann->category }}</span>
                                </div>
                                <p class="text-xs text-slate-600">{{ $ann->body }}</p>
                            </div>
                        @empty
                            <p class="text-xs text-slate-500 py-4 text-center">No announcements posted yet.</p>
                        @endforelse
                    </div>
                </section>

                <section class="lg:col-span-7">
                    <x-ui.table id="my-tickets-table" :caption="'My Support Tickets (' . $tickets->count() . ')'">
                        <thead>
                            <tr>
                                <th scope="col">Ticket No.</th>
                                <th scope="col">Category &amp; Subject</th>
                                <th scope="col">Status</th>
                                <th scope="col">Staff Reply</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($tickets as $tkt)
                                <tr>
                                    <th scope="row">{{ $tkt->ticket_number }}</th>
                                    <td data-label="Subject">
                                        <div class="font-semibold text-slate-900">{{ $tkt->subject }}</div>
                                        <div class="text-xs text-slate-500">{{ $tkt->category }}</div>
                                    </td>
                                    <td data-label="Status">{{ $tkt->status }}</td>
                                    <td data-label="Reply" class="text-xs text-slate-600">{{ $tkt->admin_reply ?? 'Awaiting review' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-slate-500 py-6">No support tickets raised yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </section>
            </div>
        @endif

        {{-- Modals --}}
        <x-ui.modal id="assoc-lead-modal" title="Register Client Lead">
            <form method="POST" action="{{ route('associate.leads.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Client Name *</label>
                        <input name="name" type="text" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                        <input name="mobile" type="text" inputmode="numeric" required placeholder="+91 9876543210" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input name="email" type="email" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                        <input name="city" type="text" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Budget (₹)</label>
                        <input name="budget" type="number" step="0.01" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Interested Project</label>
                        <select name="interested_project_id" class="form-control">
                            <option value="">Any Active Project</option>
                            @foreach ($activeProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">Submit Lead</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="assoc-ticket-modal" title="Raise Support Ticket">
            <form method="POST" action="{{ route('associate.tickets.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                    <select name="category" class="form-control" required>
                        <option value="KYC">KYC / Bank Verification</option>
                        <option value="COMMISSION">Commission / Payout Query</option>
                        <option value="LEAD">Lead Attribution</option>
                        <option value="PLOT">Plot / Site Visit</option>
                        <option value="OTHER">Other</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Subject *</label>
                    <input name="subject" type="text" required class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Details *</label>
                    <textarea name="message" rows="3" required class="form-control"></textarea>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">Submit Ticket</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
