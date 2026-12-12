@php
    $access = $moduleAccess ?? [];
    $activeTab = request()->string('tab')->toString();
    $currentProject = request()->route('project');

    $linkClass = static fn (bool $active, string $activeClasses): string => $active
        ? "sidebar-nav-link flex items-center gap-2.5 rounded-xl border px-2.5 py-2 text-[13px] font-semibold shadow-2xs {$activeClasses}"
        : 'sidebar-nav-link flex items-center gap-2.5 rounded-xl border border-transparent px-2.5 py-2 text-[13px] font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition';

    $subLinkClass = static fn (bool $active, string $activeColor = 'text-emerald-900 bg-emerald-50 font-semibold'): string => $active
        ? "flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[12px] transition {$activeColor}"
        : 'flex items-center gap-2 rounded-lg px-2.5 py-1.5 text-[12px] font-medium text-slate-500 hover:bg-white hover:text-slate-900 transition';
@endphp

<ul class="space-y-1">
    <li class="sidebar-section-title pt-1 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
        Menu
    </li>

    {{-- 1. Dashboard --}}
    <li>
        <a
            href="{{ route('admin.dashboard') }}"
            data-tooltip="Dashboard"
            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif
            class="{{ $linkClass(request()->routeIs('admin.dashboard'), 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Dashboard</span>
        </a>
    </li>

    {{-- 2. Master Management (Policy & Slabs) --}}
    @if ($access['settings'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.settings.*', 'admin.roles-permissions.*')) open @endif>
                <summary
                    data-tooltip="Master Management"
                    class="{{ $linkClass(request()->routeIs('admin.settings.*', 'admin.roles-permissions.*'), 'bg-orange-50/90 border-orange-200 text-orange-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-orange-100/80 text-orange-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <circle cx="12" cy="12" r="3" /><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.85 1 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Master &amp; Policy</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                @php $setTab = $activeTab !== '' ? $activeTab : 'policy'; @endphp
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.settings.policy'))
                        <a href="{{ route('admin.settings.index', ['tab' => 'policy']) }}" class="{{ $subLinkClass(request()->routeIs('admin.settings.*') && $setTab === 'policy', 'text-orange-900 bg-orange-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.settings.*') && $setTab === 'policy' ? 'bg-orange-600' : 'bg-slate-300' }}"></span>
                            <span>Company Policy</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.settings.slabs'))
                        <a href="{{ route('admin.settings.index', ['tab' => 'slabs']) }}" class="{{ $subLinkClass(request()->routeIs('admin.settings.*') && $setTab === 'slabs', 'text-orange-900 bg-orange-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.settings.*') && $setTab === 'slabs' ? 'bg-orange-600' : 'bg-slate-300' }}"></span>
                            <span>Rank Slabs (5%–18%)</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.settings.logs'))
                        <a href="{{ route('admin.settings.index', ['tab' => 'logs']) }}" class="{{ $subLinkClass(request()->routeIs('admin.settings.*') && $setTab === 'logs', 'text-orange-900 bg-orange-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.settings.*') && $setTab === 'logs' ? 'bg-orange-600' : 'bg-slate-300' }}"></span>
                            <span>Activity Logs</span>
                        </a>
                    @endif
                    @if (auth()->user()?->hasRole(\App\Enums\UserRole::SuperAdmin) && $user?->canAccess('sub.settings.roles'))
                        <a href="{{ route('admin.roles-permissions.index') }}" class="{{ $subLinkClass(request()->routeIs('admin.roles-permissions.*'), 'text-orange-900 bg-orange-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.roles-permissions.*') ? 'bg-orange-600' : 'bg-slate-300' }}"></span>
                            <span>Roles &amp; Permissions</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 3. Lead Management --}}
    @if ($access['leads'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.leads.*')) open @endif>
                <summary
                    data-tooltip="Lead Management"
                    class="{{ $linkClass(request()->routeIs('admin.leads.*'), 'bg-violet-50/90 border-violet-200 text-violet-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-violet-100/80 text-violet-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="8.5" cy="7" r="4" /><line x1="20" y1="8" x2="20" y2="14" /><line x1="23" y1="11" x2="17" y2="11" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Lead Management</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.leads.category'))
                        <a href="{{ route('admin.leads.categories') }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.categories'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.categories') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Add Category</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.leads.source'))
                        <a href="{{ route('admin.leads.sources') }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.sources'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.sources') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Add Source</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.leads.create'))
                        <a href="{{ route('admin.leads.create') }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.create'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.create') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Add Lead</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.leads.report'))
                        <a href="{{ route('admin.leads.report') }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.report'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.report') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Lead Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.leads.followup'))
                        <a href="{{ route('admin.leads.follow-ups') }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.follow-ups'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.follow-ups') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Follow-Up Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.leads.report'))
                        <a href="{{ route('admin.leads.index', ['tab' => 'visits']) }}" class="{{ $subLinkClass(request()->routeIs('admin.leads.index'), 'text-violet-900 bg-violet-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.leads.index') ? 'bg-violet-600' : 'bg-slate-300' }}"></span>
                            <span>Site Visits &amp; Duplicates</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 4. Associate Management --}}
    @if ($access['associates'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.associates.*', 'admin.genealogy.*')) open @endif>
                <summary
                    data-tooltip="Associate Management"
                    class="{{ $linkClass(request()->routeIs('admin.associates.*', 'admin.genealogy.*'), 'bg-teal-50/90 border-teal-200 text-teal-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-teal-100/80 text-teal-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Associate Management</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.associates.add'))
                        <a href="{{ route('admin.associates.create') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.create'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.create') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Add Associate</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.report'))
                        <a href="{{ route('admin.associates.index') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.index', 'admin.associates.show'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.index', 'admin.associates.show') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Associate Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.kyc'))
                        <a href="{{ route('admin.associates.kyc-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.kyc-report'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.kyc-report') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Associate KYC Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.direct_downline'))
                        <a href="{{ route('admin.associates.direct-downline') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.direct-downline'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.direct-downline') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Direct Downline</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.downline'))
                        <a href="{{ route('admin.associates.downline-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.downline-report'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.downline-report') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Downline Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.treeview'))
                        <a href="{{ route('admin.genealogy.index') }}" class="{{ $subLinkClass(request()->routeIs('admin.genealogy.*'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.genealogy.*') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Treeview Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.login_report'))
                        <a href="{{ route('admin.associates.login-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.login-report'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.login-report') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Associate Login Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.business_report'))
                        <a href="{{ route('admin.associates.business-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.business-report'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.business-report') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Business Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.associates.edit_rank'))
                        <a href="{{ route('admin.associates.edit-rank') }}" class="{{ $subLinkClass(request()->routeIs('admin.associates.edit-rank*'), 'text-teal-900 bg-teal-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.associates.edit-rank*') ? 'bg-teal-600' : 'bg-slate-300' }}"></span>
                            <span>Edit Associate Rank</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 4b. Advance Management --}}
    @if ($access['advance'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.advance.*')) open @endif>
                <summary
                    data-tooltip="Advance Management"
                    class="{{ $linkClass(request()->routeIs('admin.advance.*'), 'bg-amber-50/90 border-amber-200 text-amber-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Advance Management</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.advance.payment'))
                        <a href="{{ route('admin.advance.payment') }}" class="{{ $subLinkClass(request()->routeIs('admin.advance.payment'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.advance.payment') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Advance Payment</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.advance.repayment'))
                        <a href="{{ route('admin.advance.repayment') }}" class="{{ $subLinkClass(request()->routeIs('admin.advance.repayment'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.advance.repayment') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Advance Repayment</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.advance.ledger'))
                        <a href="{{ route('admin.advance.ledger') }}" class="{{ $subLinkClass(request()->routeIs('admin.advance.ledger'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.advance.ledger') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Associate Ledger</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 5. Customer Management --}}
    @if ($access['customers'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.customers.*')) open @endif>
                <summary
                    data-tooltip="Customer Management"
                    class="{{ $linkClass(request()->routeIs('admin.customers.*'), 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M23 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Customer Management</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.customers.add'))
                        <a href="{{ route('admin.customers.create') }}" class="{{ $subLinkClass(request()->routeIs('admin.customers.create'), 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.customers.create') ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Add Customer</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.customers.report'))
                        <a href="{{ route('admin.customers.index') }}" class="{{ $subLinkClass(request()->routeIs('admin.customers.index', 'admin.customers.show'), 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.customers.index', 'admin.customers.show') ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Customer Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.customers.login_report'))
                        <a href="{{ route('admin.customers.login-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.customers.login-report'), 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.customers.login-report') ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Customer Login Report</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 6. Plot Management, 7. Plot Availability, 8. Project Layout (Map) --}}
    @if ($access['plots'] ?? false)
        @php
            $isPlotMgmt = request()->routeIs('admin.projects.show')
                || (request()->routeIs('admin.plot-management.*') && ! request()->routeIs('admin.plot-management.availability'));
        @endphp
        <li>
            <details class="sidebar-group" @if ($isPlotMgmt) open @endif>
                <summary
                    data-tooltip="Plot Management"
                    class="{{ $linkClass($isPlotMgmt, 'bg-sky-50/90 border-sky-200 text-sky-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Plot Management</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.plots.plc'))
                        <a href="{{ route('admin.plot-management.plc') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.plc'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.plc') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Add PLC</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.projects'))
                        <a href="{{ route('admin.plot-management.projects') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.projects'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.projects') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Add Project</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.blocks'))
                        <a href="{{ route('admin.plot-management.blocks') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.blocks'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.blocks') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Add Block</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.add_plot'))
                        <a href="{{ route('admin.plot-management.plots.create') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.plots.create'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.plots.create') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Add Plot</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.report'))
                        <a href="{{ route('admin.plot-management.report') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.report'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.report') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Plot Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.hold'))
                        <a href="{{ route('admin.plot-management.hold') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.hold'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.hold') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Plot Hold</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.hold_report'))
                        <a href="{{ route('admin.plot-management.hold-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.hold-report'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.hold-report') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Plot Hold Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.plots.layout'))
                        <a href="{{ route('admin.plot-management.layout') }}" class="{{ $subLinkClass(request()->routeIs('admin.plot-management.layout'), 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.plot-management.layout') ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Add Project Layout</span>
                        </a>
                    @endif
                    @if ($currentProject instanceof \App\Models\Project)
                        @php $pTab = $activeTab !== '' ? $activeTab : 'map'; @endphp
                        <a href="{{ route('admin.projects.show', ['project' => $currentProject, 'tab' => 'map']) }}" class="{{ $subLinkClass(request()->routeIs('admin.projects.show') && $pTab === 'map', 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.projects.show') && $pTab === 'map' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Visual Plot Map</span>
                        </a>
                        <!-- <a href="{{ route('admin.projects.show', ['project' => $currentProject, 'tab' => 'parcels']) }}" class="{{ $subLinkClass(request()->routeIs('admin.projects.show') && $pTab === 'parcels', 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.projects.show') && $pTab === 'parcels' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Mother Land Bank</span>
                        </a>
                        <a href="{{ route('admin.projects.show', ['project' => $currentProject, 'tab' => 'inventory']) }}" class="{{ $subLinkClass(request()->routeIs('admin.projects.show') && $pTab === 'inventory', 'text-sky-900 bg-sky-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.projects.show') && $pTab === 'inventory' ? 'bg-sky-600' : 'bg-slate-300' }}"></span>
                            <span>Plot Table &amp; Pricing</span>
                        </a> -->
                    @endif
                </div>
            </details>
        </li>
        @if ($user?->canAccess('sub.plots.availability'))
        <li>
            <a
                href="{{ route('admin.plot-management.availability') }}"
                data-tooltip="Plot Availability"
                @if (request()->routeIs('admin.plot-management.availability')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.plot-management.availability'), 'bg-orange-50/90 border-orange-200 text-orange-950') }}"
            >
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-orange-100/80 text-[#EC7308]">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" /><polyline points="9 22 9 12 15 12 15 22" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Plot Availability</span>
            </a>
        </li>
        @endif
        @if ($user?->canAccess('sub.plots.layout'))
        <li>
            <a
                href="{{ route('admin.projects.index') }}"
                data-tooltip="Project Layout (Map)"
                @if (request()->routeIs('admin.projects.index')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.projects.index'), 'bg-sky-50/90 border-sky-200 text-sky-950') }}"
            >
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-100/80 text-sky-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" /><circle cx="12" cy="10" r="3" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Project Layout (Map)</span>
            </a>
        </li>
        @endif
    @endif

    {{-- 9. Booking --}}
    @if ($access['bookings'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.bookings.*')) open @endif>
                <summary
                    data-tooltip="Booking"
                    class="{{ $linkClass(request()->routeIs('admin.bookings.*'), 'bg-indigo-50/90 border-indigo-200 text-indigo-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-indigo-100/80 text-indigo-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" /><polyline points="14 2 14 8 20 8" /><line x1="16" y1="13" x2="8" y2="13" /><line x1="16" y1="17" x2="8" y2="17" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Booking</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.bookings.new'))
                        <a href="{{ route('admin.bookings.new') }}" class="{{ $subLinkClass(request()->routeIs('admin.bookings.new*'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.bookings.new*') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                            <span>New Booking</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.bookings.report'))
                        <a href="{{ route('admin.bookings.report') }}" class="{{ $subLinkClass(request()->routeIs('admin.bookings.report'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.bookings.report') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                            <span>Booking Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.bookings.reverse'))
                        <a href="{{ route('admin.bookings.reverse') }}" class="{{ $subLinkClass(request()->routeIs('admin.bookings.reverse*'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.bookings.reverse*') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                            <span>Reverse Booking</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.bookings.ledger'))
                        <a href="{{ route('admin.bookings.ledger') }}" class="{{ $subLinkClass(request()->routeIs('admin.bookings.ledger'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.bookings.ledger') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                            <span>Booking Ledger</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.bookings.registry'))
                        <a href="{{ route('admin.bookings.index') }}" class="{{ $subLinkClass(request()->routeIs('admin.bookings.index'), 'text-indigo-900 bg-indigo-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.bookings.index') ? 'bg-indigo-600' : 'bg-slate-300' }}"></span>
                            <span>Bookings &amp; Registry</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 10. Accounts / Finance & Payouts --}}
    @if ($access['accounts'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.accounts.*', 'admin.brokerage.*', 'admin.commissions.*', 'admin.payouts.*', 'admin.reports.*')) open @endif>
                <summary
                    data-tooltip="Accounts & Finance"
                    class="{{ $linkClass(request()->routeIs('admin.accounts.*', 'admin.brokerage.*', 'admin.commissions.*', 'admin.payouts.*', 'admin.reports.*'), 'bg-amber-50/90 border-amber-200 text-amber-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-amber-100/80 text-amber-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <rect x="2" y="5" width="20" height="14" rx="2" /><line x1="2" y1="10" x2="22" y2="10" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Accounts</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                @php
                    $finTab = $activeTab !== '' ? $activeTab : 'preview';
                    $payTab = $activeTab !== '' ? $activeTab : 'batches';
                @endphp
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.accounts.closing') && $user?->canAccess('btn.payout_authorize'))
                        <a href="{{ route('admin.accounts.closing-generate') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.closing-generate*'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.closing-generate*') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Generate Closing</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.reverse_closing') && $user?->canAccess('btn.reverse'))
                        <a href="{{ route('admin.accounts.closing-reverse') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.closing-reverse*'), 'text-rose-900 bg-rose-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.closing-reverse*') ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                            <span>Reverse Closing</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.expense_heads'))
                        <a href="{{ route('admin.accounts.expense-heads') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.expense-heads*'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.expense-heads*') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Add Expense Head</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.expenses'))
                        <a href="{{ route('admin.accounts.expenses.create') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.expenses.*'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.expenses.*') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Add Expense</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.expense_report'))
                        <a href="{{ route('admin.accounts.expense-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.expense-report'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.expense-report') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Expense Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.direct_income'))
                        <a href="{{ route('admin.accounts.direct-income-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.direct-income-report'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.direct-income-report') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Direct Income Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.level_income'))
                        <a href="{{ route('admin.accounts.level-income-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.level-income-report'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.level-income-report') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Level Income Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.transaction_report'))
                        <a href="{{ route('admin.accounts.transaction-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.transaction-report'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.transaction-report') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Transaction Report</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.business_report'))
                        <a href="{{ route('admin.accounts.business-report') }}" class="{{ $subLinkClass(request()->routeIs('admin.accounts.business-report'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.accounts.business-report') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Business Report</span>
                        </a>
                    @endif
                    <div class="my-1 border-t border-slate-200/80"></div>
                    @if ($user?->canAccess('sub.accounts.commissions'))
                        <a href="{{ route('admin.commissions.index', ['tab' => 'ledger']) }}" class="{{ $subLinkClass(request()->routeIs('admin.commissions.*'), 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.commissions.*') ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Commission Ledger</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.accounts.payout_batches'))
                        <a href="{{ route('admin.payouts.index', ['tab' => 'batches']) }}" class="{{ $subLinkClass(request()->routeIs('admin.payouts.*') && $payTab === 'batches', 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.payouts.*') && $payTab === 'batches' ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>Payout Batches</span>
                        </a>
                        <a href="{{ route('admin.payouts.index', ['tab' => 'deductions']) }}" class="{{ $subLinkClass(request()->routeIs('admin.payouts.*') && $payTab === 'deductions', 'text-amber-900 bg-amber-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.payouts.*') && $payTab === 'deductions' ? 'bg-amber-600' : 'bg-slate-300' }}"></span>
                            <span>TDS Rules &amp; Loans</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 11. Rewards & Support --}}
    @if ($access['engagement'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.engagement.*')) open @endif>
                <summary
                    data-tooltip="Rewards & Support"
                    class="{{ $linkClass(request()->routeIs('admin.engagement.*'), 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" /><path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" /><path d="M4 22h16" /><path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" /><path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" /><path d="M18 2H6v7a6 6 0 0 0 12 0V2Z" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Rewards &amp; Support</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                @php $engTab = $activeTab !== '' ? $activeTab : 'rewards'; @endphp
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    @if ($user?->canAccess('sub.engagement.rewards'))
                        <a href="{{ route('admin.engagement.index', ['tab' => 'rewards']) }}" class="{{ $subLinkClass(request()->routeIs('admin.engagement.*') && $engTab === 'rewards', 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.engagement.*') && $engTab === 'rewards' ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Reward Claims</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.engagement.support'))
                        <a href="{{ route('admin.engagement.index', ['tab' => 'tickets']) }}" class="{{ $subLinkClass(request()->routeIs('admin.engagement.*') && $engTab === 'tickets', 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.engagement.*') && $engTab === 'tickets' ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Support Tickets</span>
                        </a>
                    @endif
                    @if ($user?->canAccess('sub.engagement.announcements'))
                        <a href="{{ route('admin.engagement.index', ['tab' => 'announcements']) }}" class="{{ $subLinkClass(request()->routeIs('admin.engagement.*') && $engTab === 'announcements', 'text-emerald-900 bg-emerald-50 font-semibold') }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.engagement.*') && $engTab === 'announcements' ? 'bg-emerald-600' : 'bg-slate-300' }}"></span>
                            <span>Announcements</span>
                        </a>
                    @endif
                </div>
            </details>
        </li>
    @endif

    {{-- 12. Website CMS & 13. Users & Impersonate --}}
    @if (($access['cms'] ?? false) || ($access['users'] ?? false))
        <li class="sidebar-section-title pt-2.5 pb-0.5 px-2.5 text-[10px] font-display font-semibold uppercase tracking-[0.12em] text-slate-400">
            Website &amp; Users
        </li>
        @if ($access['cms'] ?? false)
        <li>
            <details class="sidebar-group" @if (request()->routeIs('admin.landing-cms.*')) open @endif>
                <summary
                    data-tooltip="Website CMS"
                    class="{{ $linkClass(request()->routeIs('admin.landing-cms.*'), 'bg-rose-50/90 border-rose-200 text-rose-950') }} justify-between cursor-pointer list-none"
                >
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-100/80 text-rose-700">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2" /><line x1="3" y1="9" x2="21" y2="9" />
                            </svg>
                        </span>
                        <span class="sidebar-label truncate">Website CMS</span>
                    </span>
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="sidebar-chevron shrink-0 text-slate-400 transition-transform duration-150" aria-hidden="true">
                        <polyline points="6 9 12 15 18 9" />
                    </svg>
                </summary>
                @php $cmsTab = $activeTab !== '' ? $activeTab : 'corridors'; @endphp
                <div class="sidebar-dropdown-items mt-1 ml-4 pl-2.5 border-l border-slate-200 space-y-0.5 pr-1">
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'branding']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'branding', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'branding' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Brand, Logo &amp; Contact</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'content']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'content', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'content' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Pages, Copy &amp; Photos</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'gallery']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'gallery', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'gallery' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Photo Gallery</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'faqs']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'faqs', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'faqs' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>FAQs (Q &amp; A)</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'testimonials']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'testimonials', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'testimonials' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Client Reviews</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'featured']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'featured', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'featured' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Showcase Cards</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'corridors']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'corridors', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'corridors' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Plot Corridors</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'options']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'options', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'options' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Form Dropdowns</span>
                    </a>
                    <a href="{{ route('admin.landing-cms.index', ['tab' => 'inquiries']) }}" class="{{ $subLinkClass(request()->routeIs('admin.landing-cms.*') && $cmsTab === 'inquiries', 'text-rose-900 bg-rose-50 font-semibold') }}">
                        <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('admin.landing-cms.*') && $cmsTab === 'inquiries' ? 'bg-rose-600' : 'bg-slate-300' }}"></span>
                        <span>Callback Inquiries</span>
                    </a>
                </div>
            </details>
        </li>
        @endif
        @if ($access['users'] ?? false)
        <li>
            <a
                href="{{ route('admin.users.index') }}"
                data-tooltip="Users & Impersonation"
                @if (request()->routeIs('admin.users.*')) aria-current="page" @endif
                class="{{ $linkClass(request()->routeIs('admin.users.*'), 'bg-emerald-50/90 border-emerald-200 text-emerald-950') }}"
            >
                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" /><circle cx="9" cy="7" r="4" /><path d="M22 21v-2a4 4 0 0 0-3-3.87" /><path d="M16 3.13a4 4 0 0 1 0 7.75" />
                    </svg>
                </span>
                <span class="sidebar-label truncate">Users &amp; Impersonate</span>
            </a>
        </li>
        @endif
    @endif

    {{-- Account Security (Available to all Staff Roles) --}}
    <li>
        <a
            href="{{ route('admin.change-password') }}"
            data-tooltip="Change Password"
            @if (request()->routeIs('admin.change-password*')) aria-current="page" @endif
            class="{{ $linkClass(request()->routeIs('admin.change-password*'), 'bg-slate-100 border-slate-300 text-slate-950') }}"
        >
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-200/80 text-slate-700">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                    <rect x="3" y="11" width="18" height="11" rx="2" /><path d="M7 11V7a5 5 0 0 1 10 0v4" />
                </svg>
            </span>
            <span class="sidebar-label truncate">Change Password</span>
        </a>
    </li>
</ul>
