<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — ' . ($siteBrand['name'] ?? config('app.name')))</title>
    @if (! empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-disabled-permissions="{{ auth()->user()?->canAccessAdminPanel() ? implode(',', \App\Services\PermissionService::disabledButtonPermissions(auth()->user(), \App\Services\PermissionService::resolveModuleFromRequest(request()))) : '' }}" class="min-h-dvh bg-gradient-to-br from-[#F8FAFC] via-[#FAF9F6] to-[#F4FBF7] text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $role = $user?->role;
        $initials = collect(explode(' ', (string) $user?->name))
            ->filter()
            ->take(2)
            ->map(static fn (string $part): string => strtoupper(substr($part, 0, 1)))
            ->implode('');
        $computedAccess = $moduleAccess ?? ($user ? \App\Services\PermissionService::moduleAccessFor($user) : []);
        $homeRoute = match ($role) {
            \App\Enums\UserRole::Associate => route('associate.dashboard'),
            \App\Enums\UserRole::Customer => route('customer.dashboard'),
            default => route('admin.dashboard'),
        };
        $sidebarPartial = match ($role) {
            \App\Enums\UserRole::Associate => 'associate.partials.sidebar-links',
            \App\Enums\UserRole::Customer => 'customer.partials.sidebar-links',
            default => 'admin.partials.sidebar-links',
        };
        $sbSettings = \App\Models\CompanySettings::query()->latest('policy_version')->first();
        $sbTheme = $sbSettings ? $sbSettings->resolvedSidebarTheme() : \App\Models\CompanySettings::sidebarPresets()['ocean_blue'];
        $sbStyle = "--sb-bg-start: {$sbTheme['bg_start']}; --sb-bg-end: {$sbTheme['bg_end']}; --sb-accent: {$sbTheme['accent']};";
        $sbThemeClass = $sbTheme['text_mode'] === 'light' ? 'sidebar-theme-light' : 'sidebar-theme-dark';
    @endphp

    {{-- Mobile Navigation Drawer (modern-web-guidance: navigation-drawer) --}}
    <dialog class="Drawer lg:hidden print:hidden" id="admin-drawer" aria-label="Workspace Navigation Drawer">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet {{ $sbThemeClass }} p-4 sm:p-5" style="{{ $sbStyle }}" aria-label="Mobile Staff Navigation">
                <div class="flex items-center justify-between gap-2 border-b border-white/10 pb-4 mb-4">
                    <div class="flex items-center gap-2.5 min-w-0">
                        @if (! empty($siteBrand['logo_url']))
                            <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" style="width: 32px; height: 32px; max-width: 32px; max-height: 32px; object-fit: contain;" class="h-8 w-8 shrink-0 rounded-lg object-contain bg-white border border-white/20 p-0.5">
                        @else
                            <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#034F2F] to-[#009966] text-white font-display font-bold text-xs shadow-sm" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                        @endif
                        <div class="min-w-0">
                            <div class="font-display font-semibold text-sm text-white truncate">{{ $siteBrand['name'] ?? config('app.name') }}</div>
                            <div class="text-[11px] font-medium text-amber-300 truncate">{{ $role?->label() }}</div>
                        </div>
                    </div>
                    <button
                        id="admin-drawer-close"
                        type="button"
                        autofocus
                        aria-label="Close menu"
                        class="rounded-lg border border-white/20 bg-white/10 px-2.5 py-1.5 text-xs font-medium text-white hover:bg-white/20"
                    >
                        Close
                    </button>
                </div>
                @include($sidebarPartial, ['moduleAccess' => $computedAccess])
                <div class="mt-4 pt-4 border-t border-white/10 text-xs space-y-2">
                    <a href="{{ route('landing') }}" class="sidebar-nav-link flex items-center justify-between gap-2.5 rounded-xl border border-white/15 bg-white/10 px-2.5 py-2 hover:bg-white/20 transition text-white font-medium">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" /><line x1="2" y1="12" x2="22" y2="12" /><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                                </svg>
                            </span>
                            <span class="truncate text-xs font-semibold text-white">Public Website</span>
                        </span>
                        <span class="text-[11px] text-amber-300 font-bold">↗</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="sidebar-nav-link w-full flex items-center justify-between gap-2.5 rounded-xl border border-rose-400/30 bg-rose-500/20 px-2.5 py-2 hover:bg-rose-500/35 transition text-rose-100 font-medium cursor-pointer">
                            <span class="flex items-center gap-2.5 min-w-0">
                                <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-500/30 text-rose-200">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                        <polyline points="16 17 21 12 16 7" />
                                        <line x1="21" y1="12" x2="9" y2="12" />
                                    </svg>
                                </span>
                                <span class="truncate text-xs font-semibold text-white">Logout</span>
                            </span>
                        </button>
                    </form>
                </div>
            </nav>
        </div>
    </dialog>

    <div id="admin-shell" data-sidebar-collapsed="false" class="admin-shell min-h-dvh flex">
        {{-- Configurable Sidebar Theme --}}
        <aside id="admin-sidebar" style="{{ $sbStyle }}" class="admin-desktop-sidebar {{ $sbThemeClass }} hidden lg:flex lg:w-64 lg:flex-col lg:fixed lg:inset-y-0 lg:left-0 border-r border-slate-200/30 shadow-md transition-all duration-200 print:hidden">
            <div class="sidebar-brand-wrap h-16 px-4 flex items-center gap-3 border-b border-white/10 border-t-3 border-t-[#EC7308] shrink-0">
                <a href="{{ $homeRoute }}" class="flex items-center gap-3 text-white no-underline min-w-0" data-tooltip="Dashboard Overview">
                    @if (! empty($siteBrand['logo_url']))
                        <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" style="width: 36px; height: 36px; max-width: 36px; max-height: 36px; object-fit: contain;" class="h-9 w-9 shrink-0 rounded-xl object-contain bg-white border border-white/20 p-0.5 shadow-2xs">
                    @else
                        <span class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#034F2F] via-[#009966] to-[#EC7308] text-white font-display font-bold text-xs tracking-wider shadow-sm" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                    @endif
                    <div class="sidebar-brand-text min-w-0">
                        <div class="font-display font-bold text-xs uppercase tracking-wider truncate text-white">{{ $siteBrand['name'] ?? config('app.name') }}</div>
                        <div class="text-[10px] font-semibold uppercase tracking-[0.12em] text-emerald-300 truncate">{{ $role?->label() }}</div>
                    </div>
                </a>
            </div>

            <nav class="sidebar-scroll flex-1 overflow-y-auto px-3 py-3" aria-label="Workspace Navigation">
                @include($sidebarPartial, ['moduleAccess' => $computedAccess])
            </nav>

            <div class="p-3 border-t border-white/10 bg-black/20 text-xs shrink-0 space-y-2">
                <a href="{{ route('landing') }}" data-tooltip="View Public Website" class="sidebar-nav-link flex items-center justify-between gap-2.5 rounded-xl border border-white/15 bg-white/10 px-2.5 py-2 hover:bg-white/20 transition text-white font-medium">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-emerald-500/20 text-emerald-300">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                <circle cx="12" cy="12" r="10" /><line x1="2" y1="12" x2="22" y2="12" /><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z" />
                            </svg>
                        </span>
                        <span class="sidebar-footer-label truncate text-xs font-semibold text-white">Public Website</span>
                    </span>
                    <span class="sidebar-footer-label text-[11px] text-amber-300 font-bold">↗</span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" data-tooltip="Logout" class="sidebar-nav-link w-full flex items-center justify-between gap-2.5 rounded-xl border border-rose-400/30 bg-rose-500/20 px-2.5 py-2 hover:bg-rose-500/35 transition text-rose-100 font-medium cursor-pointer">
                        <span class="flex items-center gap-2.5 min-w-0">
                            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-rose-500/30 text-rose-200">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true">
                                    <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                    <polyline points="16 17 21 12 16 7" />
                                    <line x1="21" y1="12" x2="9" y2="12" />
                                </svg>
                            </span>
                            <span class="sidebar-footer-label truncate text-xs font-semibold text-white">Logout</span>
                        </span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Workspace --}}
        <div class="admin-main-wrap flex-1 lg:pl-64 flex flex-col min-w-0 transition-all duration-200 print:pl-0">
            <x-ui.impersonation-banner />
            <header class="sticky top-0 z-20 h-16 bg-white/95 backdrop-blur border-t-3 border-t-[#EC7308] border-b border-slate-200/90 px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-4 print:hidden">
                <div class="flex items-center gap-3 min-w-0">
                    {{-- Mobile Drawer Trigger --}}
                    <button
                        id="admin-drawer-open"
                        type="button"
                        aria-label="Open navigation menu"
                        aria-expanded="false"
                        aria-controls="admin-drawer"
                        class="lg:hidden rounded-lg border border-slate-200 bg-slate-50 p-2 text-slate-700 hover:bg-slate-100 cursor-pointer"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <line x1="3" y1="6" x2="21" y2="6" />
                            <line x1="3" y1="12" x2="21" y2="12" />
                            <line x1="3" y1="18" x2="21" y2="18" />
                        </svg>
                    </button>

                    {{-- Desktop Sidebar Collapse/Expand Trigger --}}
                    <button
                        id="desktop-sidebar-toggle"
                        type="button"
                        aria-label="Toggle sidebar"
                        aria-expanded="true"
                        aria-controls="admin-sidebar"
                        class="hidden lg:inline-flex items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-2 text-slate-700 hover:bg-[#eaf7f0] hover:text-[#034F2F] hover:border-emerald-200 transition cursor-pointer"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <rect x="3" y="4" width="18" height="16" rx="2" />
                            <line x1="9" y1="4" x2="9" y2="20" />
                        </svg>
                    </button>

                    <div class="min-w-0">
                        <h1 class="font-display font-bold text-base sm:text-lg text-[#001935] truncate">@yield('page-title', 'Operations Dashboard')</h1>
                    </div>
                </div>

                {{-- Header Right: Compact Status + Profile Popover --}}
                <div class="flex items-center gap-3 shrink-0">
                    @if (($configurationStatus ?? null) === 'NEEDS_CONFIGURATION')
                        <a href="{{ route('admin.settings.index') }}" class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100 transition">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500" aria-hidden="true"></span>
                            <span>{{ $configurationStatus }}</span>
                        </a>
                    @endif

                    <button
                        type="button"
                        popovertarget="admin-profile-panel"
                        popovertargetaction="toggle"
                        class="inline-flex items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left hover:bg-slate-50 hover:border-slate-300 transition cursor-pointer shadow-2xs"
                    >
                        @if (! empty($user?->profile_photo_path))
                            <img src="{{ route('profile.photo', $user) }}" alt="{{ $user?->name }} Photo" class="h-8 w-8 rounded-full object-cover border border-emerald-200">
                        @else
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-gradient-to-br from-emerald-600 to-teal-700 text-white font-display text-xs font-bold">
                                {{ $initials ?: 'U' }}
                            </span>
                        @endif
                        <span class="hidden sm:block leading-tight">
                            <span class="block text-xs font-semibold text-slate-900">{{ $user?->name }}</span>
                            <span class="block text-[10px] font-semibold uppercase tracking-wider text-emerald-700">{{ $role?->label() }}</span>
                        </span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="text-slate-500" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9" />
                        </svg>
                    </button>

                    <div id="admin-profile-panel" popover="auto" class="admin-profile-panel">
                        <div class="p-4 border-b border-slate-200 bg-gradient-to-r from-emerald-50/70 to-sky-50/70">
                            <div class="text-sm font-semibold text-slate-900">{{ $user?->name }}</div>
                            <div class="text-xs text-slate-600 truncate">{{ $user?->email }}</div>
                            <div class="mt-2 inline-flex rounded-full bg-white border border-emerald-200 px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-emerald-800">
                                {{ $role?->label() }}
                            </div>
                        </div>

                        <div class="p-2 space-y-1 text-xs">
                            <a href="{{ route('landing') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                Public Website
                            </a>
                            @if ($computedAccess['settings'] ?? false)
                                <a href="{{ route('admin.settings.index') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    Company Policy &amp; Settings
                                </a>
                                <a href="{{ route('admin.landing-cms.index') }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    Landing Page CMS
                                </a>
                            @elseif ($role === \App\Enums\UserRole::Associate)
                                <a href="{{ route('associate.dashboard', ['tab' => 'kyc']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    KYC &amp; Bank Profile
                                </a>
                                <a href="{{ route('associate.dashboard', ['tab' => 'income']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    Income Statement
                                </a>
                            @elseif ($role === \App\Enums\UserRole::Customer)
                                <a href="{{ route('customer.dashboard', ['tab' => 'bookings']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    My Bookings &amp; Invoices
                                </a>
                                <a href="{{ route('customer.dashboard', ['tab' => 'plots']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    Plots for Sale
                                </a>
                                <a href="{{ route('customer.dashboard', ['tab' => 'profile']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    My Profile &amp; Photo
                                </a>
                                <a href="{{ route('customer.dashboard', ['tab' => 'support']) }}" class="block rounded-lg px-3 py-2 font-medium text-slate-700 hover:bg-slate-100">
                                    Helpdesk &amp; Support
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="pt-1 border-t border-slate-100">
                                @csrf
                                <button type="submit" class="w-full text-left rounded-lg px-3 py-2 font-semibold text-rose-700 hover:bg-rose-50 cursor-pointer">
                                    Sign Out
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <main class="flex-1 p-3 sm:p-6 lg:p-8 w-full min-w-0">
                @include('partials.flash-alerts')
                @yield('content')
            </main>
        </div>
    </div>

    {{-- Floating Tooltip for Collapsed Icon-Rail Sidebar --}}
    <div id="sidebar-floating-tooltip" popover="hint" role="tooltip" hidden class="sidebar-floating-tooltip"></div>

    <div class="toast-region" role="region" aria-label="Notifications">
        @if (session('toast'))
            <x-ui.toast
                :type="session('toast.type', 'info')"
                :message="session('toast.message')"
            />
        @elseif (session('status') || session('success'))
            <x-ui.toast
                type="success"
                :message="session('status') ?? session('success')"
            />
        @elseif (session('error'))
            <x-ui.toast
                type="error"
                :message="session('error')"
            />
        @endif
    </div>

    <p class="visually-hidden">Screen reader announcements</p>
    <div id="sr-notifications" class="visually-hidden" aria-live="polite"></div>

    @if ($user?->canAccessAdminPanel())
        <form id="admin-idle-logout-form" method="POST" action="{{ route('logout') }}" class="hidden">
            @csrf
        </form>
        <div
            id="admin-idle-warning"
            class="hidden fixed bottom-4 left-4 z-50 max-w-sm rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-xs font-medium text-amber-950 shadow-lg print:hidden"
            role="alert"
        >
            <strong class="block text-amber-900">Inactivity Warning</strong>
            <span>No activity detected. You will be automatically logged out in 1 minute. Move your mouse or press any key to stay signed in.</span>
        </div>
        <script>
            (function () {
                const timeoutMs = {{ max(60, (int) config('session.admin_idle_timeout', 600)) * 1000 }};
                const warningLeadMs = Math.min(60000, Math.floor(timeoutMs / 2));
                const storageKey = 'admin_last_activity_at';
                const warningEl = document.getElementById('admin-idle-warning');
                const logoutForm = document.getElementById('admin-idle-logout-form');

                let lastActivity = Date.now();
                let lastPersist = 0;
                let loggedOut = false;

                try {
                    localStorage.setItem(storageKey, String(lastActivity));
                } catch (_) {}

                function markActivity() {
                    if (loggedOut) return;
                    const now = Date.now();
                    lastActivity = now;
                    if (warningEl) warningEl.classList.add('hidden');
                    if (now - lastPersist >= 5000) {
                        lastPersist = now;
                        try {
                            localStorage.setItem(storageKey, String(now));
                        } catch (_) {}
                    }
                }

                ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'].forEach(function (evt) {
                    window.addEventListener(evt, markActivity, { passive: true });
                });

                window.addEventListener('storage', function (e) {
                    if (e.key === storageKey && e.newValue) {
                        const remoteTs = parseInt(e.newValue, 10);
                        if (!isNaN(remoteTs) && remoteTs > lastActivity) {
                            lastActivity = remoteTs;
                            if (warningEl) warningEl.classList.add('hidden');
                        }
                    }
                });

                setInterval(function () {
                    if (loggedOut) return;
                    try {
                        const stored = parseInt(localStorage.getItem(storageKey) || '0', 10);
                        if (!isNaN(stored) && stored > lastActivity) {
                            lastActivity = stored;
                        }
                    } catch (_) {}

                    const elapsed = Date.now() - lastActivity;
                    if (elapsed >= timeoutMs) {
                        loggedOut = true;
                        if (logoutForm) {
                            logoutForm.submit();
                        } else {
                            window.location.href = "{{ route('login') }}";
                        }
                        return;
                    }

                    if (warningEl) {
                        if (elapsed >= timeoutMs - warningLeadMs) {
                            warningEl.classList.remove('hidden');
                        } else {
                            warningEl.classList.add('hidden');
                        }
                    }
                }, 10000);
            })();
        </script>
    @endif
</body>
</html>
