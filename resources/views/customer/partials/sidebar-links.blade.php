@php
    $isInvoice = request()->routeIs('customer.bookings.invoice');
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
        Buyer Portal
    </li>
    <li>
        <a
            href="{{ route('customer.dashboard', ['tab' => 'overview']) }}"
            data-tooltip="Dashboard"
            @if (! $isInvoice && $currentTab === 'overview') aria-current="page" @endif
            class="{{ $linkClass(! $isInvoice && $currentTab === 'overview', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Dashboard</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('customer.dashboard', ['tab' => 'bookings']) }}"
            data-tooltip="My Bookings & Invoices"
            @if ($isInvoice || $currentTab === 'bookings') aria-current="page" @endif
            class="{{ $linkClass($isInvoice || $currentTab === 'bookings', 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" />
                </svg>
            </span>
            <span class="sidebar-label truncate">My Bookings &amp; Invoices</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('customer.dashboard', ['tab' => 'plots']) }}"
            data-tooltip="Plots for Sale"
            @if (! $isInvoice && $currentTab === 'plots') aria-current="page" @endif
            class="{{ $linkClass(! $isInvoice && $currentTab === 'plots', 'bg-sky-50/90 border-sky-200 text-sky-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Plots for Sale</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('customer.dashboard', ['tab' => 'profile']) }}"
            data-tooltip="My Profile & Photo"
            @if (! $isInvoice && $currentTab === 'profile') aria-current="page" @endif
            class="{{ $linkClass(! $isInvoice && $currentTab === 'profile', 'bg-indigo-50/90 border-indigo-200 text-indigo-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100/80 text-indigo-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                </svg>
            </span>
            <span class="sidebar-label truncate">My Profile &amp; Photo</span>
        </a>
    </li>
    <li>
        <a
            href="{{ route('customer.dashboard', ['tab' => 'support']) }}"
            data-tooltip="Helpdesk & Support"
            @if (! $isInvoice && $currentTab === 'support') aria-current="page" @endif
            class="{{ $linkClass(! $isInvoice && $currentTab === 'support', 'bg-amber-50/90 border-amber-200 text-amber-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Helpdesk &amp; Support</span>
        </a>
    </li>
</ul>
