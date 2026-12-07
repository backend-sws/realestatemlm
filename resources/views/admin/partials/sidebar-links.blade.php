@php
    $access = $moduleAccess ?? [];
    $linkClass = static fn (bool $active, string $activeClasses): string => $active
        ? "sidebar-nav-link flex items-center gap-3 rounded-xl border px-2.5 py-2 text-[13px] font-semibold shadow-2xs {$activeClasses}"
        : 'sidebar-nav-link flex items-center gap-3 rounded-xl border border-transparent px-2.5 py-2 text-[13px] font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition';
@endphp

<ul class="space-y-1">
    <li>
        <a
            href="{{ route('admin.dashboard') }}"
            data-tooltip="Overview"
            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            class="{{ $linkClass(request()->routeIs('admin.dashboard'), 'bg-emerald-50/80 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" /><rect x="14" y="3" width="7" height="7" /><rect x="14" y="14" width="7" height="7" /><rect x="3" y="14" width="7" height="7" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Overview</span>
        </a>
    </li>

    @if ($access['projects'] ?? false)
        <li class="sidebar-section-title pt-4 pb-1 px-3 text-[10px] font-display font-bold uppercase tracking-[0.14em] text-sky-700">
            Projects
        </li>
        <li>
            <a
                href="{{ route('admin.projects.index') }}"
                data-tooltip="Projects & Plot Inventory"
                @if (request()->routeIs('admin.projects.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.projects.*'), 'bg-sky-50/80 border-sky-200 text-sky-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Projects &amp; Plot Inventory</span>
            </a>
        </li>
    @endif

    @if ($access['sales'] ?? false)
        <li class="sidebar-section-title pt-4 pb-1 px-3 text-[10px] font-display font-bold uppercase tracking-[0.14em] text-violet-700">
            Sales &amp; CRM
        </li>
        <li>
            <a
                href="{{ route('admin.leads.index') }}"
                data-tooltip="Leads & Site Visits"
                @if (request()->routeIs('admin.leads.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.leads.*'), 'bg-violet-50/80 border-violet-200 text-violet-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-violet-100/80 text-violet-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Leads &amp; Site Visits</span>
            </a>
        </li>
        <li>
            <a
                href="{{ route('admin.bookings.index') }}"
                data-tooltip="Bookings & Registry"
                @if (request()->routeIs('admin.bookings.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.bookings.*'), 'bg-indigo-50/80 border-indigo-200 text-indigo-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100/80 text-indigo-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Bookings &amp; Registry</span>
            </a>
        </li>
    @endif

    @if ($access['associates'] ?? false)
        <li class="sidebar-section-title pt-4 pb-1 px-3 text-[10px] font-display font-bold uppercase tracking-[0.14em] text-teal-700">
            Associates
        </li>
        <li>
            <a
                href="{{ route('admin.associates.index') }}"
                data-tooltip="Associates & KYC"
                @if (request()->routeIs('admin.associates.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.associates.*'), 'bg-teal-50/80 border-teal-200 text-teal-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-100/80 text-teal-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Associates &amp; KYC</span>
            </a>
        </li>
        <li>
            <a
                href="{{ route('admin.genealogy.index') }}"
                data-tooltip="Genealogy Tree"
                @if (request()->routeIs('admin.genealogy.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.genealogy.*'), 'bg-cyan-50/80 border-cyan-200 text-cyan-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-cyan-100/80 text-cyan-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="5" r="2.5" /><circle cx="6" cy="19" r="2.5" /><circle cx="18" cy="19" r="2.5" /><path d="M12 7.5V12M12 12l-6 4.5M12 12l6 4.5" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Genealogy Tree</span>
            </a>
        </li>
    @endif

    @if ($access['finance'] ?? false)
        <li class="sidebar-section-title pt-4 pb-1 px-3 text-[10px] font-display font-bold uppercase tracking-[0.14em] text-amber-700">
            Finance
        </li>
        <li>
            <a
                href="{{ route('admin.brokerage.index') }}"
                data-tooltip="Brokerage Receipts"
                @if (request()->routeIs('admin.brokerage.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.brokerage.*'), 'bg-amber-50/80 border-amber-200 text-amber-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Brokerage Receipts</span>
            </a>
        </li>
    @endif

    @if ($access['settings'] ?? false)
        <li class="sidebar-section-title pt-4 pb-1 px-3 text-[10px] font-display font-bold uppercase tracking-[0.14em] text-rose-700">
            Governance
        </li>
        <li>
            <a
                href="{{ route('admin.landing-cms.index') }}"
                data-tooltip="Landing Page CMS"
                @if (request()->routeIs('admin.landing-cms.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.landing-cms.*'), 'bg-rose-50/80 border-rose-200 text-rose-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-rose-100/80 text-rose-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <rect x="3" y="4" width="18" height="16" rx="2" /><line x1="3" y1="9" x2="21" y2="9" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Landing Page CMS</span>
            </a>
        </li>
        <li>
            <a
                href="{{ route('admin.settings.index') }}"
                data-tooltip="Policy & Rank Slabs"
                @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.settings.*'), 'bg-orange-50/80 border-orange-200 text-orange-950') }}"
            >
                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-orange-100/80 text-orange-700">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Policy &amp; Rank Slabs</span>
            </a>
        </li>
    @endif
</ul>
