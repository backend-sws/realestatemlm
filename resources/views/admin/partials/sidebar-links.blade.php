@php
    $access = $moduleAccess ?? [];
@endphp

<ul class="space-y-1.5 text-sm">
    <li>
        <a
            href="{{ route('admin.dashboard') }}"
            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            class="flex items-center justify-between rounded-xl px-3.5 py-2.5 font-medium transition {{ request()->routeIs('admin.dashboard') ? 'bg-emerald-500/20 text-emerald-200 font-semibold' : 'text-slate-200 hover:bg-white/10' }}"
        >
            <span>Unified Overview</span>
        </a>
    </li>

    @if ($access['projects'] ?? false)
        <li class="pt-4 px-3.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300/80">
            Project Manager Module
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#projects-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Projects &amp; RERA</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 2</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#projects-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Plot Inventory &amp; Holds</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 2</span>
            </a>
        </li>
    @endif

    @if ($access['sales'] ?? false)
        <li class="pt-4 px-3.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300/80">
            Sales Admin Module
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#sales-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>CRM Leads &amp; Duplicates</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 2</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#sales-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Site Visits &amp; Bookings</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 2</span>
            </a>
        </li>
    @endif

    @if ($access['associates'] ?? false)
        <li class="pt-4 px-3.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300/80">
            Associate Network
        </li>
        <li>
            <a
                href="{{ route('admin.associates.index') }}"
                @if (request()->routeIs('admin.associates.*')) aria-current="page" @endif
                class="flex items-center justify-between rounded-xl px-3.5 py-2 transition {{ request()->routeIs('admin.associates.*') ? 'bg-emerald-500/20 text-emerald-200 font-semibold' : 'text-slate-200 hover:bg-white/10' }}"
            >
                <span>Associates &amp; KYC</span>
                <span class="rounded bg-emerald-500/20 text-emerald-200 px-1.5 py-0.5 text-[10px]">Live</span>
            </a>
        </li>
        <li>
            <a
                href="{{ route('admin.genealogy.index') }}"
                @if (request()->routeIs('admin.genealogy.*')) aria-current="page" @endif
                class="flex items-center justify-between rounded-xl px-3.5 py-2 transition {{ request()->routeIs('admin.genealogy.*') ? 'bg-emerald-500/20 text-emerald-200 font-semibold' : 'text-slate-200 hover:bg-white/10' }}"
            >
                <span>Genealogy Tree</span>
                <span class="rounded bg-emerald-500/20 text-emerald-200 px-1.5 py-0.5 text-[10px]">Live</span>
            </a>
        </li>
    @endif

    @if ($access['finance'] ?? false)
        <li class="pt-4 px-3.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300/80">
            Finance Admin Module
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#finance-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Brokerage &amp; Commissions</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 3</span>
            </a>
        </li>
        <li>
            <a href="{{ route('admin.dashboard') }}#finance-module" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Payout Batches &amp; TDS</span>
                <span class="rounded bg-white/10 px-1.5 py-0.5 text-[10px]">Phase 4</span>
            </a>
        </li>
    @endif

    @if ($access['settings'] ?? false)
        <li class="pt-4 px-3.5 text-[11px] font-bold uppercase tracking-wider text-emerald-300/80">
            Super Admin Governance
        </li>
        <li>
            <a
                href="{{ route('admin.landing-cms.index') }}"
                @if (request()->routeIs('admin.landing-cms.*')) aria-current="page" @endif
                class="flex items-center justify-between rounded-xl px-3.5 py-2 transition {{ request()->routeIs('admin.landing-cms.*') ? 'bg-emerald-500/20 text-emerald-200 font-semibold' : 'text-slate-200 hover:bg-white/10' }}"
            >
                <span>Landing CMS &amp; Inquiries</span>
                <span class="rounded bg-emerald-500/20 text-emerald-200 px-1.5 py-0.5 text-[10px]">Live</span>
            </a>
        </li>
        <li>
            <a
                href="{{ route('admin.settings.index') }}"
                @if (request()->routeIs('admin.settings.*')) aria-current="page" @endif
                class="flex items-center justify-between rounded-xl px-3.5 py-2 transition {{ request()->routeIs('admin.settings.*') ? 'bg-emerald-500/20 text-emerald-200 font-semibold' : 'text-slate-200 hover:bg-white/10' }}"
            >
                <span>Policy &amp; Rank Slabs</span>
                <span class="rounded bg-amber-400/20 text-amber-200 px-1.5 py-0.5 text-[10px]">Config</span>
            </a>
        </li>
    @endif

    @if ($access['audit'] ?? false)
        <li>
            <a href="{{ route('admin.dashboard') }}#audit-section" class="flex items-center justify-between rounded-xl px-3.5 py-2 text-slate-200 hover:bg-white/10">
                <span>Audit Trail</span>
                <span class="rounded bg-emerald-500/20 text-emerald-200 px-1.5 py-0.5 text-[10px]">Live</span>
            </a>
        </li>
    @endif
</ul>
