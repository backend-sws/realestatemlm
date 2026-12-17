@extends('layouts.admin')

@section('title', 'Associate Portal — ' . config('app.name'))
@section('page-title', 'Associate Portal — ' . ($associate->associate_code ?? 'Partner'))

@section('content')
    <div class="space-y-5 w-full">
        {{-- Top Identity Strip (flush with header, compact & thin) --}}
        <section class="-mt-3 sm:-mt-6 lg:-mt-8 -mx-3 sm:-mx-6 lg:-mx-8 bg-white border-b border-slate-200 px-3 sm:px-6 py-2.5 flex flex-wrap items-center justify-between gap-2 print:hidden">
            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 min-w-0 text-xs">
                <span class="font-display text-sm font-bold text-[#001935]">{{ $user->name }}</span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200' }}">
                    KYC: {{ $associate->kyc_status->label() }}
                </span>
                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide bg-indigo-50 text-indigo-900 border border-indigo-200">
                    Rank: {{ $rankEval['name'] ?? ($associate->rankSlab?->name ?? 'Default') }} ({{ number_format((float) ($rankEval['rate'] ?? ($associate->rankSlab?->commission_rate ?? 0)), 2) }}%)
                </span>
                <span class="text-slate-300 hidden sm:inline">|</span>
                <span class="text-slate-600">ID: <strong class="font-mono text-[#034F2F]">{{ $associate->associate_code }}</strong></span>
                <span class="text-slate-300 hidden md:inline">|</span>
                <span class="text-slate-600 hidden md:inline">Sponsor: <strong>{{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</strong></span>
            </div>

            <div class="flex flex-wrap items-center gap-1.5">
                @unless ($associate->isLeadershipAccount())
                    <button type="button" command="show-modal" commandfor="assoc-lead-modal" class="btn-primary btn-sm">+ Register Client Lead</button>
                @endunless
                <button type="button" command="show-modal" commandfor="assoc-ticket-modal" class="btn-secondary btn-sm">+ Support Ticket</button>
                <a href="{{ route('associate.dashboard', ['tab' => 'income']) }}" class="btn-secondary btn-sm">Income Statement</a>
            </div>
        </section>

        {{-- TAB 1: OVERVIEW & RANK PROGRESS --}}
        @if ($activeTab === 'overview')
            {{-- 5 Gradient Business & Income Cards matching Reference --}}
            <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div style="background: linear-gradient(135deg, #2b6cb0 0%, #1a365d 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Total Self Business</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($selfBusiness) }}</div>
                        @if (($legacySelfBusiness ?? 0) > 0)
                            <div class="mt-1 text-[11px] font-semibold text-white/90">+ ₹ {{ number_format($legacySelfBusiness) }} Prior Opening (Rewards Only)</div>
                        @endif
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #e53e3e 0%, #9b2c2c 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Total Group Business</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($groupBusiness) }}</div>
                        @if (($legacyGroupBusiness ?? 0) > 0)
                            <div class="mt-1 text-[11px] font-semibold text-white/90">+ ₹ {{ number_format($legacyGroupBusiness) }} Prior Opening (Rewards Only)</div>
                        @endif
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #22c55e 0%, #15803d 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Direct Income</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($directIncome) }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Team Income</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($teamIncome) }}</div>
                    </div>
                </div>

                <div style="background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);" class="rounded-2xl p-6 min-h-[128px] text-white shadow-md flex items-center justify-between gap-4">
                    <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-2xl bg-white/20 text-3xl font-bold">₹</span>
                    <div class="text-right">
                        <div class="text-xs font-bold uppercase tracking-wider text-white/85">Total Income</div>
                        <div class="mt-1.5 font-display text-3xl font-extrabold">₹ {{ number_format($directIncome + $teamIncome) }}</div>
                    </div>
                </div>
            </section>

            {{-- Personal Information & My Summary Panels --}}
            <section class="grid gap-5 lg:grid-cols-2">
                <div class="rounded-2xl border border-orange-200 bg-white shadow-xs overflow-hidden">
                    <div style="background-color: #EC7308;" class="px-5 py-3 text-white font-display text-sm font-bold">
                        Personal Information
                    </div>
                    <div class="p-5 space-y-3 text-xs">
                        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                            <span style="width: 44px; height: 44px;" class="inline-flex items-center justify-center rounded-full bg-[#eaf7f0] text-[#034F2F] font-display font-bold text-base shrink-0">
                                {{ strtoupper(substr((string) $user->name, 0, 2)) }}
                            </span>
                            <div class="text-base font-bold text-[#001935]">{{ $user->name }}</div>
                        </div>
                        <dl class="space-y-2">
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Associate ID</dt><dd class="font-mono font-bold text-[#034F2F]">{{ $associate->associate_code }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Designation</dt><dd class="font-semibold">{{ $rankEval['name'] ?? 'Associate' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Phone</dt><dd class="font-mono">{{ $user->mobile }}</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="rounded-2xl border border-indigo-200 bg-white shadow-xs overflow-hidden">
                    <div style="background-color: #4f46e5;" class="px-5 py-3 text-white font-display text-sm font-bold">
                        My Summary
                    </div>
                    <div class="p-5 text-xs">
                        <dl class="space-y-2.5">
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Date of Registration</dt><dd class="font-medium">{{ $associate->created_at?->format('d M Y h:i A') }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Activation Date</dt><dd class="font-medium">{{ $associate->activated_at?->format('d M Y h:i A') ?? 'Pending' }}</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">My Total Self Business</dt><dd class="font-bold text-[#034F2F]">{{ number_format($selfBusiness) }} INR</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">My Team Business</dt><dd class="font-bold text-[#001935]">{{ number_format($groupBusiness) }} INR</dd></div>
                            <div class="flex justify-between gap-2"><dt class="text-slate-500">Paid / Pending Payout</dt><dd class="font-semibold text-amber-800">₹{{ number_format($paidTotal) }} Paid &middot; ₹{{ number_format($pendingCommission) }} Pending</dd></div>
                        </dl>
                    </div>
                </div>
            </section>

            <div class="grid gap-6 lg:grid-cols-12 items-start">
                {{-- Referral Links, Tracking & Direct WhatsApp / Social Share (temporarily hidden) --}}
                @if (false)
                <section class="lg:col-span-12 rounded-2xl border border-emerald-200 bg-white p-4 sm:p-6 shadow-sm space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">Associate Share Links &amp; Live Tracking</div>
                            <h2 class="text-base font-bold text-slate-900">Share Your Link to Invite Customers &amp; Build Your Team</h2>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-full bg-slate-100 px-3 py-1 font-semibold text-slate-800">
                                Link Clicks: <strong>{{ $referralStats['clicks'] }}</strong>
                            </span>
                            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 font-semibold text-emerald-900">
                                Direct Team Joined: <strong>{{ $referralStats['team_joined_count'] }}</strong>
                            </span>
                            <span class="rounded-full bg-sky-50 border border-sky-200 px-3 py-1 font-semibold text-sky-900">
                                Referred Customers: <strong>{{ $referralStats['customers_joined_count'] }}</strong>
                            </span>
                            <span class="rounded-full bg-amber-50 border border-amber-200 px-3 py-1 font-semibold text-amber-900">
                                Plot Inquiries: <strong>{{ $referralStats['inquiries_count'] }}</strong>
                            </span>
                        </div>
                    </div>

                    <div class="grid gap-5 md:grid-cols-2">
                        {{-- Customer Referral Link Card --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div>
                                <div class="text-xs font-bold text-slate-900">Customer Plot Discovery &amp; Signup Link</div>
                                <p class="text-[11px] text-slate-600">Anyone opening this link who signs up or requests a site visit is tracked under your Customers tab.</p>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="text" readonly value="{{ $referralStats['customer_landing_url'] }}" aria-label="Customer Referral Link" class="form-control bg-white font-mono text-xs min-w-0 flex-1">
                                <button type="button" data-copy-text="{{ $referralStats['customer_landing_url'] }}" class="btn-primary btn-sm shrink-0">
                                    Copy Link
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ $referralStats['whatsapp_customer_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700 transition">
                                    WhatsApp Share
                                </a>
                                <a href="{{ $referralStats['telegram_customer_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-sky-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-sky-700 transition">
                                    Telegram
                                </a>
                                <a href="{{ $referralStats['facebook_customer_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-indigo-700 transition">
                                    Facebook
                                </a>
                                <a href="{{ $referralStats['twitter_customer_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-slate-800 transition">
                                    X / Twitter
                                </a>
                                <button type="button" data-share-url="{{ $referralStats['customer_landing_url'] }}" data-share-title="Verified RERA Plots" class="btn-secondary btn-sm">
                                    Share…
                                </button>
                            </div>
                        </div>

                        {{-- Associate Team Referral Link Card --}}
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                            <div>
                                <div class="text-xs font-bold text-slate-900">Associate Team Invite Link (Associate ID: <span class="font-mono text-emerald-800">{{ $associate->associate_code }}</span>)</div>
                                <p class="text-[11px] text-slate-600">New Associates joining through this link automatically appear in your Team Tree under Level 1.</p>
                            </div>
                            <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                <input type="text" readonly value="{{ $referralStats['team_invite_url'] }}" aria-label="Associate Team Invite Link" class="form-control bg-white font-mono text-xs min-w-0 flex-1">
                                <button type="button" data-copy-text="{{ $referralStats['team_invite_url'] }}" class="btn-primary btn-sm shrink-0">
                                    Copy Link
                                </button>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <a href="{{ $referralStats['whatsapp_team_url'] }}" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-emerald-700 transition">
                                    WhatsApp Team Invite
                                </a>
                                <button type="button" data-copy-text="{{ $referralStats['customer_signup_url'] }}" class="btn-secondary btn-sm">
                                    Copy Direct Buyer Signup Link
                                </button>
                            </div>
                        </div>
                    </div>
                </section>
                @endif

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

        {{-- TAB 2A: DIRECT MEMBERS --}}
        @if ($activeTab === 'direct-members')
            @php
                $directMembers = $downlines->where('depth', 1)->values();
            @endphp
            <section class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Direct Members ({{ $directMembers->count() }})</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Associates sponsored directly by you ({{ $associate->associate_code }}). Personal contact &amp; KYC documents stay privacy-protected.</p>
                    </div>
                    <button type="button" data-copy-text="{{ $referralStats['team_invite_url'] }}" class="btn-primary btn-sm">
                        Copy Team Invite Link
                    </button>
                </div>

                <x-ui.table id="associate-direct-members-table" :caption="'Direct Sponsored Members (' . $directMembers->count() . ' Associates)'">
                    <thead>
                        <tr>
                            <th scope="col">S.L.</th>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Rank &amp; %</th>
                            <th scope="col">Status &amp; KYC</th>
                            <th scope="col">Self Business (₹)</th>
                            <th scope="col">Group Business (₹)</th>
                            <th scope="col">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($directMembers as $index => $member)
                            <tr>
                                <td data-label="S.L.">{{ $index + 1 }}</td>
                                <th scope="row">{{ $member['associate_code'] }}</th>
                                <td data-label="Name">{{ $member['name'] }}</td>
                                <td data-label="Rank"><span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-bold text-indigo-900">{{ $member['rank_name'] ?? 'Default' }} ({{ number_format((float) ($member['rank_rate'] ?? 0), 2) }}%)</span></td>
                                <td data-label="KYC">{{ $member['status'] }} • {{ $member['kyc_status'] }}</td>
                                <td data-label="Self">₹{{ number_format($member['self_business']) }}</td>
                                <td data-label="Group">₹{{ number_format($member['group_business']) }}</td>
                                <td data-label="Joined" class="text-xs text-slate-500">{{ $member['joined_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-500 py-8">No direct members yet. Share your Associate ID <strong class="font-mono">{{ $associate->associate_code }}</strong> to onboard direct associates.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 2B: DOWNLINE MEMBERS (ALL LEVELS) --}}
        @if ($activeTab === 'downline-members')
            <section class="space-y-6">
                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Downline Members ({{ $downlines->count() }})</h2>
                        <p class="text-xs text-slate-600 mt-0.5">Complete multi-level downline list across all levels (privacy-protected — personal contact &amp; KYC documents are hidden).</p>
                    </div>
                    <button type="button" data-copy-text="{{ $referralStats['team_invite_url'] }}" class="btn-primary btn-sm">
                        Copy Team Invite Link
                    </button>
                </div>

                <x-ui.table id="associate-downline-table" data-no-pagination="true" :caption="'My Downline Network (' . $downlines->count() . ' Associates • Privacy Protected)'">
                    <thead>
                        <tr>
                            <th scope="col">S.L.</th>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Rank &amp; %</th>
                            <th scope="col">Level</th>
                            <th scope="col">Status &amp; KYC</th>
                            <th scope="col">Self Business (₹)</th>
                            <th scope="col">Group Business (₹)</th>
                            <th scope="col">Joined</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($downlines as $index => $member)
                            <tr>
                                <td data-label="S.L.">{{ $index + 1 }}</td>
                                <th scope="row">{{ $member['associate_code'] }}</th>
                                <td data-label="Name">{{ $member['name'] }}</td>
                                <td data-label="Rank"><span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-bold text-indigo-900">{{ $member['rank_name'] ?? 'Default' }} ({{ number_format((float) ($member['rank_rate'] ?? 0), 2) }}%)</span></td>
                                <td data-label="Level">Level {{ $member['depth'] }}</td>
                                <td data-label="KYC">{{ $member['status'] }} • {{ $member['kyc_status'] }}</td>
                                <td data-label="Self">₹{{ number_format($member['self_business']) }}</td>
                                <td data-label="Group">₹{{ number_format($member['group_business']) }}</td>
                                <td data-label="Joined" class="text-xs text-slate-500">{{ $member['joined_at'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="text-center text-slate-500 py-8">No downline associates yet. Share your Associate ID <strong class="font-mono">{{ $associate->associate_code }}</strong> to onboard team members.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 2C: NETWORK TREE (A16) --}}
        @if ($activeTab === 'network')
            <section class="space-y-6">
                <x-ui.genealogy-canvas
                    id="associate-genealogy-canvas"
                    :roots="[$downlineTree]"
                    title="Visual Team Hierarchy Tree (Canvas)"
                    subtitle="Drag to pan, zoom, search any downline ID/name, or click a card to view level and business totals (personal contact & KYC docs stay private)."
                />

                <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">My Interactive Sponsor Genealogy List</h2>
                            <p class="text-xs text-slate-600">Expand levels to inspect your direct and multi-level downline team (privacy-protected — personal contact &amp; KYC documents are hidden).</p>
                        </div>
                        <button type="button" data-copy-text="{{ $referralStats['team_invite_url'] }}" class="btn-primary btn-sm">
                            Copy Team Invite Link
                        </button>
                    </div>

                    @include('associate.partials.tree-node', ['node' => $downlineTree])
                </div>
            </section>
        @endif

        {{-- TAB 3: REFERRED CUSTOMERS, MY LEADS & SALES --}}
        @if ($activeTab === 'leads')
            <div class="space-y-6">
                @include('associate.partials.filter-bar', [
                    'tab' => 'leads',
                    'fromDate' => $fromDate,
                    'toDate' => $toDate,
                    'search' => $search,
                    'searchPlaceholder' => 'Search lead name, mobile, city, status...',
                ])
                {{-- Customers who joined via Associate's Link --}}
                <x-ui.table id="referred-customers-table" :caption="'Customers Joined via My Associate Link (' . $referredCustomers->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Customer Name</th>
                            <th scope="col">Mobile / Email</th>
                            <th scope="col">Joined</th>
                            <th scope="col">Plot Bookings</th>
                            <th scope="col">Total Value (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($referredCustomers as $cust)
                            <tr>
                                <th scope="row">{{ $cust['name'] }}</th>
                                <td data-label="Contact">
                                    <span class="font-mono text-xs">{{ $cust['mobile'] }}</span>
                                    <span class="block text-[11px] text-slate-500">{{ $cust['email'] }}</span>
                                </td>
                                <td data-label="Joined" class="text-xs text-slate-500">{{ $cust['joined_at'] }}</td>
                                <td data-label="Bookings">{{ $cust['bookings_count'] }}</td>
                                <td data-label="Value">₹{{ number_format($cust['purchase_value']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No customer signups via your associate link yet. Share your Customer Link from Overview.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                {{-- Public Callback Inquiries received via Associate Link --}}
                <x-ui.table id="referred-inquiries-table" :caption="'Callback Inquiries via My Associate Link (' . $referredInquiries->count() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Visitor Name</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Preferred Area &amp; Size</th>
                            <th scope="col">Type</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($referredInquiries as $inq)
                            <tr>
                                <th scope="row">{{ $inq->full_name }}</th>
                                <td data-label="Mobile" class="font-mono text-xs">{{ $inq->normalized_mobile }}</td>
                                <td data-label="Area">{{ $inq->preferred_area }} {{ $inq->plot_dimension ? '• ' . $inq->plot_dimension : '' }}</td>
                                <td data-label="Type">{{ $inq->inquiry_type }}</td>
                                <td data-label="Status">{{ $inq->status }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-6">No landing page inquiries tracked via your link yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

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
                <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div style="background-color: #0b1c5d;" class="px-5 py-3 text-white font-display text-sm font-bold flex items-center justify-between gap-3">
                        <span>Total Payout</span>
                        <button type="button" data-print-statement class="rounded-md bg-white/15 px-3 py-1 text-xs font-semibold text-white hover:bg-white/25">Print Statement</button>
                    </div>
                    <div class="p-5">
                        <h2 class="text-xl font-bold text-slate-900 mb-4">My Payout Report</h2>
                        @include('associate.partials.filter-bar', [
                            'tab' => 'income',
                            'fromDate' => $fromDate,
                            'toDate' => $toDate,
                            'search' => $search,
                            'searchPlaceholder' => 'Search batch, booking, status, ref...',
                        ])
                        <div class="overflow-x-auto border border-slate-200 rounded-lg">
                            <table id="my-payouts-table" class="min-w-full divide-y divide-slate-200 text-xs">
                                <thead class="bg-slate-50 text-slate-700 font-semibold">
                                    <tr>
                                        <th class="px-3 py-2.5 text-left">S.N.</th>
                                        <th class="px-3 py-2.5 text-left">Period</th>
                                        <th class="px-3 py-2.5 text-right">Direct Income</th>
                                        <th class="px-3 py-2.5 text-right">Team Income</th>
                                        <th class="px-3 py-2.5 text-right">Back Forward</th>
                                        <th class="px-3 py-2.5 text-right">Total Income</th>
                                        <th class="px-3 py-2.5 text-right">TDS</th>
                                        <th class="px-3 py-2.5 text-right">Process Charge</th>
                                        <th class="px-3 py-2.5 text-right">Loan Deduction</th>
                                        <th class="px-3 py-2.5 text-right">Payable Amount</th>
                                        <th class="px-3 py-2.5 text-right">Carry Forward</th>
                                        <th class="px-3 py-2.5 text-left">Paid Status</th>
                                        <th class="px-3 py-2.5 text-left">Payment Date</th>
                                        <th class="px-3 py-2.5 text-left">Remarks</th>
                                        <th class="px-3 py-2.5 text-center">Details</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 bg-white">
                                    @forelse ($payoutLines as $line)
                                        <tr class="hover:bg-slate-50">
                                            <td class="px-3 py-2.5 font-medium text-slate-700">{{ $loop->iteration }}</td>
                                            <td class="px-3 py-2.5 font-mono text-slate-700">{{ $line->batch?->period_end?->format('Y-m-d') ?? $line->batch?->batch_code }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->direct_income, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->team_income, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->back_forward, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right font-semibold">{{ number_format((float) $line->total_income, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->tds_amount, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->processing_charge, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->loan_deduction, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right font-bold text-slate-900">{{ number_format((float) $line->payable_amount, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $line->carry_forward, 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 font-semibold {{ strtoupper((string) $line->paid_status) === 'PAID' ? 'text-emerald-600' : 'text-amber-600' }}">
                                                {{ ucfirst(strtolower((string) $line->paid_status)) }}
                                            </td>
                                            <td class="px-3 py-2.5 font-mono text-slate-600">{{ $line->paid_at?->format('d-m-Y') ?? '—' }}</td>
                                            <td class="px-3 py-2.5 text-slate-600">{{ $line->remarks ?? '' }}</td>
                                            <td class="px-3 py-2.5 text-center">
                                                <a href="{{ route('associate.payouts.statement', $line) }}" target="_blank" style="background-color: #2563eb;" class="inline-block rounded px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90">
                                                    Details
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="15" class="px-3 py-8 text-center text-slate-500">No payout batches issued yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                                @if ($payoutLines->isNotEmpty())
                                    <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-300">
                                        <tr>
                                            <td class="px-3 py-2.5"></td>
                                            <td class="px-3 py-2.5">Total</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('direct_income'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('team_income'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('back_forward'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('total_income'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('tds_amount'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('processing_charge'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('loan_deduction'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('payable_amount'), 0, '.', '') }}</td>
                                            <td class="px-3 py-2.5 text-right">{{ number_format((float) $payoutLines->sum('carry_forward'), 0, '.', '') }}</td>
                                            <td colspan="4" class="px-3 py-2.5"></td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </section>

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
            </div>
        @endif

        {{-- TAB 5: REWARD MILESTONE TRACKER --}}
        @if ($activeTab === 'rewards')
            <section class="space-y-4">
                @if (($legacySelfBusiness ?? 0) > 0 || ($legacyGroupBusiness ?? 0) > 0 || ! empty($rewardStartingRankLevel))
                    <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <strong>Reward Qualifying Business:</strong>
                            Self ₹{{ number_format($rewardSelfBusiness ?? $selfBusiness) }}
                            <span class="text-slate-600">(Live ₹{{ number_format($selfBusiness) }} + Prior Opening ₹{{ number_format($legacySelfBusiness ?? 0) }})</span>
                            •
                            Team ₹{{ number_format($rewardGroupBusiness ?? $groupBusiness) }}
                            <span class="text-slate-600">(Live ₹{{ number_format($groupBusiness) }} + Prior Opening ₹{{ number_format($legacyGroupBusiness ?? 0) }})</span>
                        </div>
                        @if (! empty($rewardStartingRankLevel))
                            <span class="rounded-full bg-amber-200/70 px-2.5 py-0.5 font-bold text-amber-950">
                                Rewards Start From Rank {{ $rewardStartingRankLevel }}
                            </span>
                        @endif
                    </div>
                @endif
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

        {{-- TAB 5B: VIEW / EDIT PROFILE --}}
        @if ($activeTab === 'profile')
            <div class="grid gap-6 lg:grid-cols-12 items-start">
                <section class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                    <div class="flex items-center gap-4 border-b border-slate-100 pb-4">
                        @if ($user->profile_photo_path)
                            <img src="{{ route('profile.photo', $user) }}" alt="{{ $user->name }}" class="h-16 w-16 rounded-full object-cover border border-slate-200 shrink-0">
                        @else
                            <div class="h-16 w-16 rounded-full bg-emerald-100 text-emerald-900 flex items-center justify-center text-xl font-bold shrink-0">
                                {{ strtoupper(substr((string) $user->name, 0, 2)) }}
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h2 class="text-base font-bold text-slate-900 truncate">{{ $user->name }}</h2>
                            <p class="text-xs font-mono text-slate-600">{{ $associate->associate_code }}</p>
                            <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                                KYC: {{ $associate->kyc_status->label() }}
                            </span>
                        </div>
                    </div>

                    <dl class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Current Rank</dt>
                            <dd class="font-semibold text-indigo-900">{{ $rankEval['name'] ?? ($associate->rankSlab?->name ?? 'Associate') }} ({{ number_format((float) ($rankEval['rate'] ?? ($associate->rankSlab?->commission_rate ?? 0)), 2) }}%)</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Sponsor</dt>
                            <dd class="font-semibold text-slate-900 text-right">
                                {{ $associate->sponsor?->user?->name ? $associate->sponsor->user->name . ' (' . $associate->sponsor->associate_code . ')' : 'Direct / Root' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Mobile</dt>
                            <dd class="font-semibold text-slate-900">{{ $user->mobile }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Email</dt>
                            <dd class="font-semibold text-slate-900 truncate">{{ $user->email }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Account Status</dt>
                            <dd class="font-semibold text-emerald-700">{{ ucfirst(strtolower((string) ($associate->status ?? 'ACTIVE'))) }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Joined On</dt>
                            <dd class="font-semibold text-slate-900">{{ $associate->created_at?->format('d M Y') ?? '—' }}</dd>
                        </div>
                    </dl>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap gap-2">
                        <a href="{{ route('associate.welcome-letter') }}" target="_blank" class="btn-outline btn-xs">Open Welcome Letter</a>
                        <a href="{{ route('associate.dashboard', ['tab' => 'kyc']) }}" class="btn-outline btn-xs">Bank &amp; KYC Details</a>
                    </div>
                </section>

                <section class="lg:col-span-8 rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-6 py-4">
                        <h2 class="font-display text-base font-bold text-slate-900">View / Edit Associate Profile</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Update your personal, contact, address, nominee details, or login password.</p>
                    </div>
                    <form method="POST" action="{{ route('associate.profile.update') }}" enctype="multipart/form-data" class="p-6 space-y-6">
                        @csrf
                        @method('PUT')

                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Personal Information</h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                                    <input type="text" name="name" value="{{ old('name', $user->name) }}" required class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile Number *</label>
                                    <input type="text" name="mobile" value="{{ old('mobile', $user->mobile) }}" required class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Address *</label>
                                    <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Father / Husband Name</label>
                                    <input type="text" name="father_husband_name" value="{{ old('father_husband_name', $associate->father_husband_name) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                                    <select name="gender" class="form-control">
                                        <option value="">Select Gender</option>
                                        <option value="Male" @selected(old('gender', $associate->gender) === 'Male')>Male</option>
                                        <option value="Female" @selected(old('gender', $associate->gender) === 'Female')>Female</option>
                                        <option value="Other" @selected(old('gender', $associate->gender) === 'Other')>Other</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $associate->date_of_birth?->format('Y-m-d')) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Aadhar Number</label>
                                    <input type="text" name="aadhar_number" value="{{ old('aadhar_number', $associate->aadhar_number) }}" class="form-control" placeholder="12-digit Aadhar number">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Profile Photo</label>
                                    <input type="file" name="profile_photo" accept="image/*" class="form-control text-xs">
                                    @if ($user->profile_photo_path)
                                        <label class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-rose-600">
                                            <input type="checkbox" name="remove_photo" value="1">
                                            <span>Remove current photo</span>
                                        </label>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Address Details</h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Address</label>
                                    <input type="text" name="address" value="{{ old('address', $associate->address) }}" class="form-control" placeholder="House / Street / Village / Mohalla">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Landmark</label>
                                    <input type="text" name="landmark" value="{{ old('landmark', $associate->landmark) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                                    <input type="text" name="city" value="{{ old('city', $associate->city) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">State</label>
                                    <input type="text" name="state" value="{{ old('state', $associate->state) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Country</label>
                                    <input type="text" name="country" value="{{ old('country', $associate->country ?? 'India') }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Pincode</label>
                                    <input type="text" name="pincode" value="{{ old('pincode', $associate->pincode) }}" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Nominee Details</h3>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Name</label>
                                    <input type="text" name="nominee_name" value="{{ old('nominee_name', $associate->nominee_name) }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Relation</label>
                                    <input type="text" name="nominee_relation" value="{{ old('nominee_relation', $associate->nominee_relation) }}" class="form-control" placeholder="Spouse / Son / Daughter / Father">
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-100">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3">Change Password (Optional)</h3>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Current Password</label>
                                    <input type="password" name="current_password" class="form-control" autocomplete="current-password">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">New Password</label>
                                    <input type="password" name="new_password" class="form-control" autocomplete="new-password">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password</label>
                                    <input type="password" name="new_password_confirmation" class="form-control" autocomplete="new-password">
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Save Profile</button>
                        </div>
                    </form>
                </section>
            </div>
        @endif

        {{-- TAB 6: ASSOCIATE SELF-KYC & DOCUMENT UPLOAD --}}
        @if ($activeTab === 'kyc')
            <div class="grid gap-6 lg:grid-cols-12 items-start">
                <section class="lg:col-span-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <h2 class="text-base font-bold text-slate-900">Current KYC Summary</h2>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                            {{ $associate->kyc_status->label() }}
                        </span>
                    </div>

                    <dl class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Account Name</dt>
                            <dd class="font-semibold text-slate-900">{{ $associate->account_holder_name ?: $user->name }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">PAN Number</dt>
                            <dd class="font-mono font-bold text-slate-900">{{ $pan_masked }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Bank Account</dt>
                            <dd class="font-mono font-bold text-slate-900">{{ $bank_masked }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">IFSC Code</dt>
                            <dd class="font-mono font-semibold text-slate-800">{{ $associate->ifsc_code ?: 'Not Provided' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Bank &amp; Branch</dt>
                            <dd class="font-semibold text-slate-800">{{ $associate->bank_name ?: 'Not Provided' }} {{ $associate->branch_name ? '(' . $associate->branch_name . ')' : '' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500">Account Type</dt>
                            <dd class="font-semibold text-slate-800">{{ $associate->account_type ?: 'Savings' }}</dd>
                        </div>
                    </dl>

                    @if ($associate->kyc_status === \App\Enums\KycStatus::Rejected && $associate->kyc_rejection_reason)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-800">
                            <strong>Rejection Reason:</strong> {{ $associate->kyc_rejection_reason }}
                        </div>
                    @endif

                    <div class="pt-3 border-t border-slate-100 space-y-2 text-xs">
                        <div class="font-bold text-slate-700">Uploaded Documents</div>
                        <div class="flex flex-wrap gap-2">
                            @if ($associate->pan_document_path)
                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'pan']) }}" class="btn-secondary btn-sm">
                                    Download PAN Card
                                </a>
                            @else
                                <span class="text-slate-500">PAN proof not uploaded</span>
                            @endif

                            @if ($associate->aadhar_document_path)
                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'aadhar']) }}" class="btn-secondary btn-sm">
                                    Download Aadhaar
                                </a>
                            @endif

                            @if ($associate->bank_proof_path)
                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'bank']) }}" class="btn-secondary btn-sm">
                                    Download Bank Proof
                                </a>
                            @endif
                        </div>
                    </div>
                </section>

                <section class="lg:col-span-8 rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-6 py-4">
                        <h2 class="font-display text-sm font-bold uppercase tracking-wide">Your Bank Detail — Submit / Update KYC</h2>
                        <p class="text-xs mt-0.5">Submitting updated bank or KYC details sets status to <strong>Pending Verification</strong> until Admin/Finance approves.</p>
                    </div>

                    <form method="POST" action="{{ route('associate.kyc.submit') }}" enctype="multipart/form-data" class="p-6 space-y-5">
                        @csrf

                        <div class="grid gap-4 sm:grid-cols-3">
                            <div>
                                <label for="self-acc-name" class="block text-xs font-semibold text-slate-700 mb-1">Account Name</label>
                                <input id="self-acc-name" name="account_holder_name" type="text" value="{{ old('account_holder_name', $associate->account_holder_name ?? $user->name) }}" class="form-control">
                            </div>

                            <div>
                                <label for="self-acc" class="block text-xs font-semibold text-slate-700 mb-1">Account No.</label>
                                <input id="self-acc" name="bank_account_number" type="text" inputmode="numeric" placeholder="Leave blank to keep existing" class="form-control">
                                @error('bank_account_number')
                                    <span class="text-xs text-rose-700">{{ $message }}</span>
                                @enderror
                            </div>

                            <div>
                                <label for="self-bank" class="block text-xs font-semibold text-slate-700 mb-1">Bank *</label>
                                <input id="self-bank" name="bank_name" type="text" required value="{{ old('bank_name', $associate->bank_name) }}" placeholder="e.g. SBI, HDFC, IOB" class="form-control">
                                @error('bank_name')
                                    <span class="text-xs text-rose-700">{{ $message }}</span>
                                @enderror
                            </div>

                            <div>
                                <label for="self-branch" class="block text-xs font-semibold text-slate-700 mb-1">Branch Name</label>
                                <input id="self-branch" name="branch_name" type="text" value="{{ old('branch_name', $associate->branch_name) }}" placeholder="Branch city/area" class="form-control">
                            </div>

                            <div>
                                <label for="self-ifsc" class="block text-xs font-semibold text-slate-700 mb-1">IFS Code *</label>
                                <input id="self-ifsc" name="ifsc_code" type="text" required value="{{ old('ifsc_code', $associate->ifsc_code) }}" placeholder="SBIN0001234" class="form-control uppercase">
                                @error('ifsc_code')
                                    <span class="text-xs text-rose-700">{{ $message }}</span>
                                @enderror
                            </div>

                            <div>
                                <label for="self-acc-type" class="block text-xs font-semibold text-slate-700 mb-1">Account Type</label>
                                <select id="self-acc-type" name="account_type" class="form-control">
                                    <option value="Savings" @selected(old('account_type', $associate->account_type ?? 'Savings') === 'Savings')>Savings</option>
                                    <option value="Current" @selected(old('account_type', $associate->account_type) === 'Current')>Current</option>
                                </select>
                            </div>

                            <div>
                                <label for="self-pan" class="block text-xs font-semibold text-slate-700 mb-1">PAN No. (e.g. ABCDE1234F)</label>
                                <input id="self-pan" name="pan_number" type="text" placeholder="Leave blank to keep existing" class="form-control uppercase">
                                @error('pan_number')
                                    <span class="text-xs text-rose-700">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        <div class="pt-4 border-t border-slate-200 space-y-3">
                            <h3 class="font-display text-xs font-bold uppercase tracking-wider text-[#034F2F]">Upload KYC And Bank Details</h3>
                            <div class="grid gap-4 sm:grid-cols-3">
                                <div>
                                    <label for="self-pan-doc" class="block text-xs font-semibold text-slate-700 mb-1">Upload PAN Card</label>
                                    <input id="self-pan-doc" name="pan_document" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    @error('pan_document')
                                        <span class="text-xs text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div>
                                    <label for="self-aadhar-doc" class="block text-xs font-semibold text-slate-700 mb-1">Upload Aadhaar Card</label>
                                    <input id="self-aadhar-doc" name="aadhar_document" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    @error('aadhar_document')
                                        <span class="text-xs text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div>
                                    <label for="self-bank-doc" class="block text-xs font-semibold text-slate-700 mb-1">Upload Bank Details (Cheque / Passbook)</label>
                                    <input id="self-bank-doc" name="bank_proof" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    @error('bank_proof')
                                        <span class="text-xs text-rose-700">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 pt-2">
                            <button type="submit" class="btn-primary">
                                Submit KYC &amp; Documents for Approval
                            </button>
                            <a href="{{ route('associate.dashboard', ['tab' => 'kyc']) }}" class="btn-danger">Cancel</a>
                        </div>
                    </form>
                </section>
            </div>
        @endif

        {{-- TAB 7: ANNOUNCEMENTS & SUPPORT TICKETS --}}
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

        {{-- TAB: VIEW PLOTS --}}
        @if ($activeTab === 'plots')
            <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-6 py-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-base font-bold">Available Plots Inventory</h2>
                        <p class="text-xs">Live vacant plots across active projects ready for client site visits &amp; booking.</p>
                    </div>
                    <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-[#034F2F]">{{ $availablePlots->count() }} Available</span>
                </div>
                <div class="p-4">
                    @include('associate.partials.filter-bar', [
                        'tab' => 'plots',
                        'search' => $search,
                        'showDates' => false,
                        'searchPlaceholder' => 'Search plot no., project, block, facing...',
                    ])
                    <x-ui.table id="assoc-view-plots-table" caption="Available Plots">
                        <thead>
                            <tr>
                                <th scope="col">Plot No</th>
                                <th scope="col">Project</th>
                                <th scope="col">Block</th>
                                <th scope="col">Area (Sqft)</th>
                                <th scope="col">Facing / Dim</th>
                                <th scope="col">PLC</th>
                                <th scope="col">Net Price (₹)</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($availablePlots as $pl)
                                <tr>
                                    <th scope="row">{{ $pl->plot_number }}</th>
                                    <td data-label="Project">{{ $pl->project?->name ?? '—' }}</td>
                                    <td data-label="Block">{{ $pl->block?->name ?? $pl->block_sector ?? '—' }}</td>
                                    <td data-label="Area">{{ number_format((float) $pl->area, 2) }}</td>
                                    <td data-label="Facing">{{ $pl->facing ?: '—' }} {{ ($pl->width_ft && $pl->length_ft) ? '(' . (int) $pl->width_ft . '×' . (int) $pl->length_ft . ')' : '' }}</td>
                                    <td data-label="PLC">{{ $pl->plcCharge?->name ?? '—' }}</td>
                                    <td data-label="Price" class="font-bold text-[#034F2F]">₹{{ number_format($pl->netPrice()) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-slate-500 py-8">No available plots right now.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </div>
            </section>
        @endif

        {{-- TAB: VISUAL PLOT AVAILABILITY (HOUSE GRID) --}}
        @if ($activeTab === 'plot-availability')
            @php
                $blocksByProject = $visualProjects->mapWithKeys(fn ($p) => [
                    $p->id => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
                ]);
            @endphp
            <div class="space-y-5">
                <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
                    <div class="admin-card-header px-5 py-3.5 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="font-display text-sm font-bold tracking-wide uppercase">Visual Plot Availability</h2>
                            <p class="text-xs text-slate-600 mt-0.5">Live project &amp; block plot map showing Available, Booked/Held, and Sold units.</p>
                        </div>
                        <a href="{{ route('associate.dashboard', ['tab' => 'plots']) }}" class="btn-outline btn-xs">Switch to Table View</a>
                    </div>

                    <div class="p-5 space-y-5">
                        <form method="GET" action="{{ route('associate.dashboard') }}" class="grid gap-4 md:grid-cols-3 items-end">
                            <input type="hidden" name="tab" value="plot-availability">
                            <div>
                                <label for="assoc-avail-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project</label>
                                <select id="assoc-avail-project" name="project_id" class="form-control">
                                    @foreach ($visualProjects as $vp)
                                        <option value="{{ $vp->id }}" @selected($selectedVisualProjectId === $vp->id)>{{ $vp->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="assoc-avail-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Block</label>
                                <select id="assoc-avail-block" name="project_block_id" class="form-control">
                                    <option value="">All Blocks</option>
                                </select>
                            </div>

                            <div>
                                <button type="submit" class="btn-primary">Search</button>
                            </div>
                        </form>

                        <div class="flex flex-wrap items-center justify-around gap-4 rounded-xl border border-emerald-100 bg-[#f6fbf8] px-4 py-3">
                            <div class="flex items-center gap-2 text-xs font-bold text-[#034F2F]">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="#16a34a" aria-hidden="true">
                                    <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                                </svg>
                                <span>Available</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold text-amber-700">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="#eab308" aria-hidden="true">
                                    <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                                </svg>
                                <span>Booked / Held</span>
                            </div>
                            <div class="flex items-center gap-2 text-xs font-bold text-rose-700">
                                <svg width="26" height="26" viewBox="0 0 24 24" fill="#dc2626" aria-hidden="true">
                                    <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                                </svg>
                                <span>Sold</span>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
                    <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                        <h3 class="font-display text-sm font-bold text-[#034F2F]">
                            Plot Availability {{ $selectedVisualProject ? '— ' . $selectedVisualProject->name : '' }}
                        </h3>
                        <span class="text-xs font-semibold text-[#c25500]">{{ $visualPlots->count() }} Plot(s)</span>
                    </div>

                    <div class="p-6">
                        @if ($selectedVisualProject)
                            <h4 class="text-center font-display text-xl font-bold text-[#001935] mb-6">{{ $selectedVisualProject->name }}</h4>
                        @endif

                        <div class="grid gap-5 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                            @forelse ($visualPlots as $vPlot)
                                @php
                                    $houseColor = match ($vPlot->status) {
                                        \App\Enums\PlotStatus::Available => '#16a34a',
                                        \App\Enums\PlotStatus::SoldRegistered => '#dc2626',
                                        default => '#eab308',
                                    };
                                    $dimension = ($vPlot->width_ft && $vPlot->length_ft)
                                        ? ((int) $vPlot->width_ft . 'X' . (int) $vPlot->length_ft)
                                        : '—';
                                @endphp
                                <div class="flex flex-col items-center text-center rounded-xl border border-slate-100 bg-[#fafdfb] p-3 hover:border-emerald-300 hover:shadow-xs transition">
                                    <svg width="38" height="38" viewBox="0 0 24 24" fill="{{ $houseColor }}" class="mb-1.5 drop-shadow-2xs" aria-hidden="true">
                                        <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                                    </svg>
                                    <div class="font-display text-xs font-bold text-[#001935]">{{ $vPlot->plot_number }}</div>
                                    <div class="mt-1 space-y-0.5 text-[11px] text-slate-600 leading-snug">
                                        <div>Area : <span class="font-semibold text-slate-800">{{ number_format((float) $vPlot->area, 0) }}sqft.</span></div>
                                        <div>Facing : <span class="font-semibold text-slate-800">{{ $vPlot->facing ?: '—' }}</span></div>
                                        <div>Dimension : <span class="font-semibold text-slate-800">{{ $dimension }}</span></div>
                                        <div>PLC : <span class="font-semibold text-slate-800">{{ $vPlot->plcCharge?->name ?? '—' }}</span></div>
                                        <div class="pt-0.5 font-bold text-[#034F2F]">₹{{ number_format($vPlot->netPrice(), 0) }}</div>
                                    </div>
                                </div>
                            @empty
                                <div class="col-span-full text-center text-slate-500 py-10">
                                    No plots found for this project/block.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </section>
            </div>

            <script>
                (function () {
                    const blocksByProject = @json($blocksByProject);
                    const projectSelect = document.getElementById('assoc-avail-project');
                    const blockSelect = document.getElementById('assoc-avail-block');
                    const selectedBlockId = "{{ $selectedVisualBlockId }}";
                    if (!projectSelect || !blockSelect) return;

                    function populateBlocks() {
                        const pid = projectSelect.value;
                        const blocks = blocksByProject[pid] || [];
                        blockSelect.innerHTML = '<option value="">All Blocks</option>';
                        blocks.forEach(function (b) {
                            const opt = document.createElement('option');
                            opt.value = b.id;
                            opt.textContent = b.name;
                            if (String(b.id) === String(selectedBlockId)) {
                                opt.selected = true;
                            }
                            blockSelect.appendChild(opt);
                        });
                    }

                    projectSelect.addEventListener('change', populateBlocks);
                    populateBlocks();
                })();
            </script>
        @endif

        {{-- TAB: TEAM PURCHASE PLOT --}}
        @if ($activeTab === 'team-plots')
            <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-6 py-4">
                    <h2 class="font-display text-base font-bold">My Team Plot Booking Details</h2>
                    <p class="text-xs">Self and downline team plot bookings with area, price, paid amount, and balance due.</p>
                </div>
                <div class="p-4">
                    @include('associate.partials.filter-bar', [
                        'tab' => 'team-plots',
                        'fromDate' => $fromDate,
                        'toDate' => $toDate,
                        'search' => $search,
                        'searchPlaceholder' => 'Search associate ID, name, plot, project...',
                    ])
                    <x-ui.table id="assoc-team-plots-table" caption="My Team Plot Booking Details">
                        <thead>
                            <tr>
                                <th scope="col">S.N.</th>
                                <th scope="col">Booking Date</th>
                                <th scope="col">Associate ID</th>
                                <th scope="col">Name</th>
                                <th scope="col">Project</th>
                                <th scope="col">Plot No.</th>
                                <th scope="col">Plot Type</th>
                                <th scope="col">PLC Type</th>
                                <th scope="col">Area</th>
                                <th scope="col">Rate / Sq.ft</th>
                                <th scope="col">Price</th>
                                <th scope="col">Extra Price</th>
                                <th scope="col">Total Price</th>
                                <th scope="col">Paid Amount</th>
                                <th scope="col">Rest Amount</th>
                                <th scope="col">Details</th>
                            </tr>
                        </thead>
                        <tbody>
                            @php
                                $sumArea = 0.0;
                                $sumExtra = 0.0;
                                $sumBasePrice = 0.0;
                                $sumTotal = 0.0;
                                $sumPaid = 0.0;
                                $sumRest = 0.0;
                            @endphp
                            @forelse ($teamPlotBookings as $idx => $tb)
                                @php
                                    $tbTerms = is_array($tb->payment_terms) ? $tb->payment_terms : [];
                                    $area = (float) ($tb->plot?->area ?? 0);
                                    $plcChg = (float) ($tbTerms['plc_charges'] ?? ($tb->plot?->premium_discount ?? 0));
                                    $otherChg = (float) ($tbTerms['other_charges'] ?? 0);
                                    $extraPrice = round($plcChg + $otherChg, 2);
                                    $ratePerSqft = (float) ($tbTerms['rate_per_sqft'] ?? ($tb->plot?->ratePerUnit() ?? 0.0));
                                    $basePrice = (float) ($tbTerms['plot_amount'] ?? ($tb->plot?->base_price ?? $tb->agreed_price ?? 0));
                                    $plotType = $tb->plot?->property_type ?: 'Plot';
                                    $plcType = ! empty($tbTerms['plc_name']) ? $tbTerms['plc_name'] : ($tb->plot?->plcCharge?->name ?? '—');
                                    $total = $tb->netPayablePrice();
                                    $paid = $tb->totalPaidAmount();
                                    $rest = max(0.0, $total - $paid);
                                    $sumArea += $area;
                                    $sumExtra += $extraPrice;
                                    $sumBasePrice += $basePrice;
                                    $sumTotal += $total;
                                    $sumPaid += $paid;
                                    $sumRest += $rest;
                                @endphp
                                <tr>
                                    <th scope="row">{{ $idx + 1 }}</th>
                                    <td data-label="Date">{{ $tb->created_at?->format('d-m-Y') }}</td>
                                    <td data-label="Associate ID" class="font-mono font-semibold">{{ $tb->seller?->associate_code }}</td>
                                    <td data-label="Name">{{ $tb->seller?->user?->name }}</td>
                                    <td data-label="Project">{{ $tb->plot?->project?->name }}</td>
                                    <td data-label="Plot No" class="font-bold text-[#034F2F]">{{ $tb->plot?->plot_number }}</td>
                                    <td data-label="Plot Type">{{ $plotType }}</td>
                                    <td data-label="PLC Type">{{ $plcType }}</td>
                                    <td data-label="Area">{{ number_format($area, 0) }} {{ $tb->plot?->unit ?? 'sq.ft' }}</td>
                                    <td data-label="Rate / Sq.ft">₹{{ number_format($ratePerSqft, 2) }}</td>
                                    <td data-label="Price">₹{{ number_format($basePrice, 0) }}</td>
                                    <td data-label="Extra Price">₹{{ number_format($extraPrice, 0) }}</td>
                                    <td data-label="Total Price" class="font-bold">₹{{ number_format($total, 0) }}</td>
                                    <td data-label="Paid" class="font-semibold text-emerald-700">₹{{ number_format($paid, 0) }}</td>
                                    <td data-label="Rest" class="font-semibold text-amber-700">₹{{ number_format($rest, 0) }}</td>
                                    <td data-label="Details">
                                        <button type="button" command="show-modal" commandfor="team-booking-details-{{ $tb->id }}" class="btn-secondary btn-xs">
                                            Details
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="16" class="text-center text-slate-500 py-8">No team plot bookings recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($teamPlotBookings->isNotEmpty())
                            <tfoot>
                                <tr class="bg-[#eaf7f0] font-bold text-[#034F2F]">
                                    <td colspan="8" class="text-right">Total</td>
                                    <td>{{ number_format($sumArea, 0) }}</td>
                                    <td>—</td>
                                    <td>₹{{ number_format($sumBasePrice, 0) }}</td>
                                    <td>₹{{ number_format($sumExtra, 0) }}</td>
                                    <td>₹{{ number_format($sumTotal, 0) }}</td>
                                    <td>₹{{ number_format($sumPaid, 0) }}</td>
                                    <td>₹{{ number_format($sumRest, 0) }}</td>
                                    <td>—</td>
                                </tr>
                            </tfoot>
                        @endif
                    </x-ui.table>
                </div>
            </section>

            @foreach ($teamPlotBookings as $tb)
                @php
                    $tbTotal = $tb->netPayablePrice();
                    $tbPaid = $tb->totalPaidAmount();
                    $tbRest = max(0.0, $tbTotal - $tbPaid);
                    $tbPayments = $tb->payments->sortBy('installment_no');
                @endphp
                <x-ui.modal :id="'team-booking-details-' . $tb->id" :title="'Payment Transaction History — ' . $tb->booking_number">
                    <div class="space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                            <div>
                                <span class="text-slate-500 block">Project / Plot</span>
                                <strong class="text-[#034F2F]">{{ $tb->plot?->project?->name }} • {{ $tb->plot?->plot_number }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Total Price</span>
                                <strong class="text-slate-900">₹{{ number_format($tbTotal, 2) }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Total Paid</span>
                                <strong class="text-emerald-700">₹{{ number_format($tbPaid, 2) }}</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">Rest Amount</span>
                                <strong class="text-amber-700">₹{{ number_format($tbRest, 2) }}</strong>
                            </div>
                        </div>

                        <div class="overflow-x-auto rounded-xl border border-slate-200">
                            <table class="w-full text-xs border-collapse">
                                <thead>
                                    <tr class="bg-slate-100 text-slate-700 border-b border-slate-200">
                                        <th class="px-3 py-2 text-left">Inst #</th>
                                        <th class="px-3 py-2 text-left">Receipt No</th>
                                        <th class="px-3 py-2 text-left">Payment Date</th>
                                        <th class="px-3 py-2 text-left">Mode</th>
                                        <th class="px-3 py-2 text-left">Reference / UTR</th>
                                        <th class="px-3 py-2 text-left">Status</th>
                                        <th class="px-3 py-2 text-right">Amount (₹)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($tbPayments as $pmt)
                                        @php
                                            $pmtStatus = strtoupper((string) ($pmt->verification_status ?? 'VERIFIED'));
                                            $pmtBadge = match ($pmtStatus) {
                                                'PENDING' => 'bg-amber-100 text-amber-800',
                                                'REJECTED' => 'bg-rose-100 text-rose-800',
                                                default => 'bg-emerald-100 text-emerald-800',
                                            };
                                        @endphp
                                        <tr class="border-b border-slate-100 last:border-b-0">
                                            <td class="px-3 py-2 font-semibold">#{{ $pmt->installment_no }}</td>
                                            <td class="px-3 py-2 font-mono text-[#034F2F]">{{ $pmt->receipt_number ?: '—' }}</td>
                                            <td class="px-3 py-2">{{ $pmt->paid_at?->format('d M Y') ?? $pmt->created_at?->format('d M Y') }}</td>
                                            <td class="px-3 py-2">{{ str_replace('_', ' ', (string) $pmt->payment_mode) }}</td>
                                            <td class="px-3 py-2 font-mono text-slate-600">{{ $pmt->bank_reference ?: '—' }}</td>
                                            <td class="px-3 py-2">
                                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $pmtBadge }}">{{ $pmtStatus }}</span>
                                            </td>
                                            <td class="px-3 py-2 text-right font-bold text-slate-900">₹{{ number_format((float) $pmt->paid_amount, 2) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-3 py-6 text-center text-slate-500">No payment transactions recorded yet.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </x-ui.modal>
            @endforeach
        @endif

        {{-- TAB: BUSINESS PLAN --}}
        @if ($activeTab === 'plan')
            @php
                $formatIndianCompact = static function (float $amount): string {
                    if ($amount <= 0) {
                        return '₹0';
                    }
                    if ($amount >= 10000000) {
                        $cr = rtrim(rtrim(number_format($amount / 10000000, 2, '.', ''), '0'), '.');

                        return $cr . ' Crore';
                    }
                    if ($amount >= 100000) {
                        $lakh = rtrim(rtrim(number_format($amount / 100000, 2, '.', ''), '0'), '.');

                        return $lakh . ' Lakh';
                    }

                    return '₹' . number_format($amount);
                };

                $formatIndianRange = static function (float $min, ?float $max) use ($formatIndianCompact): string {
                    if ($max === null || $max <= $min) {
                        if (abs($min - 1010000000.0) < 1.0) {
                            return '101 - 501 Crores';
                        }

                        return $formatIndianCompact($min) . '+';
                    }

                    $stripNum = static fn (float $v, float $div): string => rtrim(rtrim(number_format($v / $div, 2, '.', ''), '0'), '.');

                    if ($min < 10000000 && $max < 10000000) {
                        $minLabel = $min <= 0 ? '0' : $stripNum($min, 100000);
                        $maxLabel = $stripNum($max, 100000);

                        return $minLabel . ' - ' . $maxLabel . ' Lakhs';
                    }

                    if ($min >= 10000000 && $max >= 10000000) {
                        return $stripNum($min, 10000000) . ' - ' . $stripNum($max, 10000000) . ' Crores';
                    }

                    return $formatIndianCompact($min) . ' - ' . $formatIndianCompact($max);
                };

                $slabList = $rankSlabs->values();
            @endphp
            <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-6 py-4">
                    <h2 class="font-display text-base font-bold">Associate Business Plan &amp; Rank Slabs</h2>
                    <p class="text-xs">Group business thresholds, differential commission rates (%), and milestone rewards.</p>
                </div>
                <div class="p-4">
                    <x-ui.table id="assoc-business-plan-table" caption="Rank Progression & Commission Plan">
                        <thead>
                            <tr>
                                <th scope="col">Level</th>
                                <th scope="col">Rank Name</th>
                                <th scope="col">Group Business Range</th>
                                <th scope="col">Commission Rate (%)</th>
                                <th scope="col">Self Business Target</th>
                                <th scope="col">Milestone Reward</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($slabList as $idx => $slab)
                                @php
                                    $nextSlab = $slabList->get($idx + 1);
                                @endphp
                                <tr class="{{ $rankEval['rank_level'] === $slab->rank_level ? 'bg-[#eaf7f0] font-semibold' : '' }}">
                                    <th scope="row">Level {{ $slab->rank_level }}</th>
                                    <td data-label="Rank">{{ $slab->name }}</td>
                                    <td data-label="Group Business">{{ $formatIndianRange((float) $slab->group_business_min, $nextSlab ? (float) $nextSlab->group_business_min : null) }}</td>
                                    <td data-label="Rate" class="font-bold text-[#034F2F]">{{ number_format((float) $slab->commission_rate, 1) }}%</td>
                                    <td data-label="Self Target">{{ $formatIndianCompact((float) $slab->self_business_target) }}</td>
                                    <td data-label="Reward">{{ $slab->reward_name ?: '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-slate-500 py-8">Business plan slabs are not configured yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </div>
            </section>
        @endif

        {{-- TAB: VIEW BUSINESS DATE WISE --}}
        @if ($activeTab === 'business-datewise')
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div style="background-color: #0b1c5d;" class="px-5 py-3 text-white font-display text-sm font-bold flex flex-wrap items-center justify-between gap-2">
                    <span>Business Details (Date Wise)</span>
                </div>
                <div class="p-5 space-y-4">
                    @include('associate.partials.filter-bar', [
                        'tab' => 'business-datewise',
                        'fromDate' => $fromDate,
                        'toDate' => $toDate,
                        'search' => $search,
                        'searchPlaceholder' => 'Search associate ID, customer, booking, mode...',
                    ])

                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table id="assoc-business-datewise-table" class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-slate-700 font-semibold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">S.L.</th>
                                    <th class="px-3 py-2.5 text-left">Associate ID</th>
                                    <th class="px-3 py-2.5 text-left">Name</th>
                                    <th class="px-3 py-2.5 text-left">Customer Code</th>
                                    <th class="px-3 py-2.5 text-left">Name</th>
                                    <th class="px-3 py-2.5 text-left">Payment Date</th>
                                    <th class="px-3 py-2.5 text-right">Amount</th>
                                    <th class="px-3 py-2.5 text-left">Payment Mode</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @forelse ($businessDateWise as $payment)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-2.5 font-mono font-semibold text-[#034F2F]">{{ $payment->booking?->seller?->associate_code ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-slate-900">{{ $payment->booking?->seller?->user?->name ?? '—' }}</td>
                                        <td class="px-3 py-2.5 font-mono text-slate-700">{{ $payment->booking?->booking_number ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-slate-900">{{ $payment->booking?->lead?->name ?? $payment->booking?->customer_name ?? '—' }}</td>
                                        <td class="px-3 py-2.5 font-mono text-slate-600">{{ $payment->paid_at?->format('d-m-Y') ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-right font-bold text-slate-900">{{ number_format((float) $payment->paid_amount, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 text-slate-700">{{ $payment->payment_mode ?: '—' }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-3 py-8 text-center text-slate-500">No business payment records found for the selected dates.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-300">
                                <tr>
                                    <td colspan="5" class="px-3 py-2.5"></td>
                                    <td class="px-3 py-2.5">Total</td>
                                    <td class="px-3 py-2.5 text-right">{{ number_format((float) $businessDateWise->sum('paid_amount'), 0, '.', '') }}</td>
                                    <td class="px-3 py-2.5"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </section>
        @endif

        {{-- TAB: EMI REPORT --}}
        @if ($activeTab === 'emi-report')
            <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                <div style="background-color: #0b1c5d;" class="px-5 py-3 text-white font-display text-sm font-bold">
                    EMI Report
                </div>
                <div class="p-5">
                    @include('associate.partials.filter-bar', [
                        'tab' => 'emi-report',
                        'fromDate' => $fromDate,
                        'toDate' => $toDate,
                        'search' => $search,
                        'searchPlaceholder' => 'Search booking no., associate ID, customer, plot...',
                    ])
                    <div class="overflow-x-auto border border-slate-200 rounded-lg">
                        <table id="assoc-emi-report-table" class="min-w-full divide-y divide-slate-200 text-xs">
                            <thead class="bg-slate-50 text-slate-700 font-semibold">
                                <tr>
                                    <th class="px-3 py-2.5 text-left">S.N.</th>
                                    <th class="px-3 py-2.5 text-left">Booking No.</th>
                                    <th class="px-3 py-2.5 text-left">Associate ID</th>
                                    <th class="px-3 py-2.5 text-left">Customer</th>
                                    <th class="px-3 py-2.5 text-left">Plot No.</th>
                                    <th class="px-3 py-2.5 text-center">Installment #</th>
                                    <th class="px-3 py-2.5 text-left">Due Date</th>
                                    <th class="px-3 py-2.5 text-right">Due Amount</th>
                                    <th class="px-3 py-2.5 text-right">Paid Amount</th>
                                    <th class="px-3 py-2.5 text-right">Balance</th>
                                    <th class="px-3 py-2.5 text-left">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white">
                                @forelse ($emiPayments as $emi)
                                    @php
                                        $balance = max(0.0, (float) $emi->due_amount - (float) $emi->paid_amount);
                                        $emiStatus = $balance <= 0.01 ? 'Paid' : ((float) $emi->paid_amount > 0 ? 'Partial' : 'Pending');
                                    @endphp
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-3 py-2.5 font-medium text-slate-700">{{ $loop->iteration }}</td>
                                        <td class="px-3 py-2.5 font-mono text-slate-700">{{ $emi->booking?->booking_number ?? '—' }}</td>
                                        <td class="px-3 py-2.5 font-mono font-semibold text-[#034F2F]">{{ $emi->booking?->seller?->associate_code ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-slate-900">{{ $emi->booking?->lead?->name ?? $emi->booking?->customer_name ?? '—' }}</td>
                                        <td class="px-3 py-2.5 font-semibold">{{ $emi->booking?->plot?->plot_number ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-center">#{{ $emi->installment_no }}</td>
                                        <td class="px-3 py-2.5 font-mono text-slate-600">{{ $emi->due_date?->format('d-m-Y') ?? '—' }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format((float) $emi->due_amount, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 text-right text-emerald-700 font-semibold">{{ number_format((float) $emi->paid_amount, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 text-right text-amber-700 font-semibold">{{ number_format($balance, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 font-semibold {{ $emiStatus === 'Paid' ? 'text-emerald-600' : ($emiStatus === 'Partial' ? 'text-blue-600' : 'text-amber-600') }}">
                                            {{ $emiStatus }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="11" class="px-3 py-8 text-center text-slate-500">No EMI / installment records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                            @if ($emiPayments->isNotEmpty())
                                @php
                                    $sumDue = (float) $emiPayments->sum('due_amount');
                                    $sumPaid = (float) $emiPayments->sum('paid_amount');
                                @endphp
                                <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-300">
                                    <tr>
                                        <td colspan="7" class="px-3 py-2.5 text-right">Total</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format($sumDue, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format($sumPaid, 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5 text-right">{{ number_format(max(0, $sumDue - $sumPaid), 0, '.', '') }}</td>
                                        <td class="px-3 py-2.5"></td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            </section>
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
