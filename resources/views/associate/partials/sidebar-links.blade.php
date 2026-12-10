@php
    $currentTab = request()->string('tab')->toString();
    if ($currentTab === '') {
        $currentTab = 'overview';
    }

    $linkClass = static fn (bool $active, string $activeClasses): string => $active
        ? "sidebar-nav-link flex items-center gap-2.5 rounded-xl border px-2.5 py-2 text-[13px] font-semibold shadow-2xs {$activeClasses}"
        : 'sidebar-nav-link flex items-center gap-2.5 rounded-xl border border-transparent px-2.5 py-2 text-[13px] font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition';

    $subLinkClass = static fn (bool $active, string $activeColor = 'text-emerald-900 bg-emerald-50 font-semibold'): string => $active
        ? "flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[12px] transition {$activeColor}"
        : 'flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[12px] font-medium text-slate-500 hover:bg-white hover:text-slate-900 transition';
@endphp

<ul class="space-y-1">
    <li class="sidebar-section-title pt-1 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
        Quick Links
    </li>

    {{-- Dashboard --}}
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'overview']) }}"
            data-tooltip="Dashboard"
            @if ($currentTab === 'overview') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'overview', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Dashboard</span>
        </a>
    </li>

    {{-- Profile --}}
    <li>
        <details class="sidebar-group" @if (in_array($currentTab, ['profile', 'kyc'], true) || request()->routeIs('associate.welcome-letter')) open @endif>
            <summary
                data-tooltip="Profile & Bank / KYC"
                class="{{ $linkClass(in_array($currentTab, ['profile', 'kyc'], true) || request()->routeIs('associate.welcome-letter'), 'bg-indigo-50/90 border-indigo-200 text-indigo-950') }} justify-between cursor-pointer list-none"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100/80 text-indigo-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                        </svg>
                    </span>
                    <span class="sidebar-label truncate">Profile</span>
                </span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                </svg>
            </summary>
            <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                <a href="{{ route('associate.welcome-letter') }}" target="_blank" class="{{ $subLinkClass(request()->routeIs('associate.welcome-letter'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('associate.welcome-letter') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                    <span>Welcome Letter</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'profile']) }}" class="{{ $subLinkClass($currentTab === 'profile', 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'profile' ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                    <span>View/Edit Profile</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'kyc']) }}" class="{{ $subLinkClass($currentTab === 'kyc', 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'kyc' ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                    <span>Bank Detail &amp; KYC Upload</span>
                </a>
            </div>
        </details>
    </li>

    {{-- Genealogy --}}
    <li>
        @php
            $isGenealogyActive = in_array($currentTab, ['direct-members', 'downline-members', 'network'], true);
        @endphp
        <details class="sidebar-group" @if ($isGenealogyActive) open @endif>
            <summary
                data-tooltip="Genealogy"
                class="{{ $linkClass($isGenealogyActive, 'bg-teal-50/90 border-teal-200 text-teal-950') }} justify-between cursor-pointer list-none"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-teal-100/80 text-teal-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <circle cx="12" cy="5" r="3" /><circle cx="5" cy="19" r="3" /><circle cx="19" cy="19" r="3" /><path d="M12 8v4M12 12H5v4M12 12h7v4" />
                        </svg>
                    </span>
                    <span class="sidebar-label truncate">Genealogy</span>
                </span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                </svg>
            </summary>
            <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                <a href="{{ route('associate.dashboard', ['tab' => 'direct-members']) }}" class="{{ $subLinkClass($currentTab === 'direct-members', 'text-teal-900 bg-teal-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'direct-members' ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                    <span>Direct Member</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'downline-members']) }}" class="{{ $subLinkClass($currentTab === 'downline-members', 'text-teal-900 bg-teal-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'downline-members' ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                    <span>Downline Members</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'network']) }}" class="{{ $subLinkClass($currentTab === 'network', 'text-teal-900 bg-teal-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'network' ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                    <span>Network Tree</span>
                </a>
            </div>
        </details>
    </li>

    {{-- Plot Details --}}
    <li>
        @php
            $isPlotsActive = in_array($currentTab, ['plots', 'plot-availability', 'team-plots'], true);
        @endphp
        <details class="sidebar-group" @if ($isPlotsActive) open @endif>
            <summary
                data-tooltip="Plot Details"
                class="{{ $linkClass($isPlotsActive, 'bg-sky-50/90 border-sky-200 text-sky-950') }} justify-between cursor-pointer list-none"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                        </svg>
                    </span>
                    <span class="sidebar-label truncate">Plot Details</span>
                </span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                </svg>
            </summary>
            <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                <a href="{{ route('associate.dashboard', ['tab' => 'plots']) }}" class="{{ $subLinkClass($currentTab === 'plots', 'text-sky-900 bg-sky-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'plots' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                    <span>View Plots</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'plot-availability']) }}" class="{{ $subLinkClass($currentTab === 'plot-availability', 'text-sky-900 bg-sky-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'plot-availability' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                    <span>Plot Availability (Visual)</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'team-plots']) }}" class="{{ $subLinkClass($currentTab === 'team-plots', 'text-sky-900 bg-sky-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'team-plots' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                    <span>Team Purchase Plot</span>
                </a>
            </div>
        </details>
    </li>

    {{-- Reports --}}
    <li>
        <details class="sidebar-group" @if (in_array($currentTab, ['business-datewise', 'emi-report', 'leads'], true)) open @endif>
            <summary
                data-tooltip="Reports"
                class="{{ $linkClass(in_array($currentTab, ['business-datewise', 'emi-report', 'leads'], true), 'bg-violet-50/90 border-violet-200 text-violet-950') }} justify-between cursor-pointer list-none"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100/80 text-violet-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </span>
                    <span class="sidebar-label truncate">Reports</span>
                </span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                </svg>
            </summary>
            <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                <a href="{{ route('associate.dashboard', ['tab' => 'business-datewise']) }}" class="{{ $subLinkClass($currentTab === 'business-datewise', 'text-violet-900 bg-violet-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'business-datewise' ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                    <span>View Business Date Wise</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'emi-report']) }}" class="{{ $subLinkClass($currentTab === 'emi-report', 'text-violet-900 bg-violet-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'emi-report' ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                    <span>EMI Report</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'leads']) }}" class="{{ $subLinkClass($currentTab === 'leads', 'text-violet-900 bg-violet-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'leads' ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                    <span>Customers &amp; Leads</span>
                </a>
            </div>
        </details>
    </li>

    {{-- Incomes --}}
    <li>
        <details class="sidebar-group" @if (in_array($currentTab, ['income', 'rewards'], true)) open @endif>
            <summary
                data-tooltip="Incomes"
                class="{{ $linkClass(in_array($currentTab, ['income', 'rewards'], true), 'bg-amber-50/90 border-amber-200 text-amber-950') }} justify-between cursor-pointer list-none"
            >
                <span class="flex items-center gap-2.5 min-w-0">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                            <rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" />
                        </svg>
                    </span>
                    <span class="sidebar-label truncate">Incomes</span>
                </span>
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                    <polyline points="6 9 12 15 18 9" />
                </svg>
            </summary>
            <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                <a href="{{ route('associate.dashboard', ['tab' => 'income']) }}" class="{{ $subLinkClass($currentTab === 'income', 'text-amber-900 bg-amber-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'income' ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                    <span>My Income</span>
                </a>
                <a href="{{ route('associate.dashboard', ['tab' => 'rewards']) }}" class="{{ $subLinkClass($currentTab === 'rewards', 'text-amber-900 bg-amber-50 font-semibold') }}">
                    <span class="h-1.5 w-1.5 rounded-full {{ $currentTab === 'rewards' ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                    <span>My Reward</span>
                </a>
            </div>
        </details>
    </li>

    {{-- Message / Support --}}
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'support']) }}"
            data-tooltip="Message & Support"
            @if ($currentTab === 'support') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'support', 'bg-rose-50/90 border-rose-200 text-rose-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100/80 text-rose-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Message &amp; Support</span>
        </a>
    </li>

    {{-- Business Plan --}}
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'plan']) }}"
            data-tooltip="Business Plan"
            @if ($currentTab === 'plan') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'plan', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20" /><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Business Plan</span>
        </a>
    </li>
</ul>
