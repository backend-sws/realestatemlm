@php
    $currentTab = request()->string('tab')->toString();
    if ($currentTab === '') {
        $currentTab = 'overview';
    }

    $linkClass = static fn (bool $active, string $activeClasses): string => $active
        ? "sidebar-nav-link flex items-center gap-2.5 rounded-xl border px-2.5 py-2 text-[13px] font-semibold shadow-2xs {$activeClasses}"
        : 'sidebar-nav-link flex items-center gap-2.5 rounded-xl border border-transparent px-2.5 py-2 text-[13px] font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition';
@endphp

<ul class="space-y-1">
    <li class="sidebar-section-title pt-1 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
        Workspace
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'overview']) }}"
            data-tooltip="Overview & Rank"
            @if ($currentTab === 'overview') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'overview', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" /><rect x="14" y="14" width="7" height="7" /><rect x="3" y="14" width="7" height="7" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Overview &amp; Rank</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'network']) }}"
            data-tooltip="Team Tree"
            @if ($currentTab === 'network') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'network', 'bg-teal-50/90 border-teal-200 text-teal-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-teal-100/80 text-teal-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <circle cx="12" cy="5" r="3" /><circle cx="5" cy="19" r="3" /><circle cx="19" cy="19" r="3" /><path d="M12 8v4M12 12H5v4M12 12h7v4" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Team Tree</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'leads']) }}"
            data-tooltip="Customers & Leads"
            @if ($currentTab === 'leads') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'leads', 'bg-violet-50/90 border-violet-200 text-violet-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100/80 text-violet-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Customers &amp; Leads</span>
        </a>
    </li>

    <li class="sidebar-section-title pt-2.5 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
        Earnings &amp; Rewards
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'income']) }}"
            data-tooltip="Commission & Payouts"
            @if ($currentTab === 'income') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'income', 'bg-amber-50/90 border-amber-200 text-amber-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Commission &amp; Payouts</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'rewards']) }}"
            data-tooltip="Milestone Rewards"
            @if ($currentTab === 'rewards') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'rewards', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" /><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" /><path d="M4 22h16" /><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Rewards</span>
        </a>
    </li>

    <li class="sidebar-section-title pt-2.5 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
        Profile &amp; Help
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'kyc']) }}"
            data-tooltip="KYC & Bank Profile"
            @if ($currentTab === 'kyc') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'kyc', 'bg-sky-50/90 border-sky-200 text-sky-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><polyline points="9 12 11 14 15 10" />
                </svg>
            </span>
            <span class="sidebar-label truncate">KYC &amp; Bank Profile</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('associate.dashboard', ['tab' => 'support']) }}"
            data-tooltip="Announcements & Support"
            @if ($currentTab === 'support') aria-current="page" @endif
            class="{{ $linkClass($currentTab === 'support', 'bg-rose-50/90 border-rose-200 text-rose-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100/80 text-rose-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Announcements &amp; Support</span>
        </a>
    </li>
</ul>
