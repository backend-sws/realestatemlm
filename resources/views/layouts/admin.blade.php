<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin Panel — ' . config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-slate-100 text-slate-900 antialiased">
    @php
        $user = auth()->user();
        $role = $user?->role;
        $computedAccess = $moduleAccess ?? [
            'projects' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager, \App\Enums\UserRole::Auditor) ?? false,
            'sales' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin, \App\Enums\UserRole::Auditor) ?? false,
            'finance' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin, \App\Enums\UserRole::Auditor) ?? false,
            'associates' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin, \App\Enums\UserRole::FinanceAdmin, \App\Enums\UserRole::Auditor) ?? false,
            'settings' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin) ?? false,
            'audit' => $user?->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin, \App\Enums\UserRole::Auditor) ?? false,
        ];
    @endphp

    {{-- Mobile Navigation Drawer (modern-web-guidance: navigation-drawer) --}}
    <dialog class="Drawer lg:hidden" id="admin-drawer" aria-label="Staff Navigation Drawer">
        <div class="Drawer-scroller">
            <nav class="Drawer-sheet p-5" aria-label="Mobile Staff Navigation">
                <div class="flex items-center justify-between border-b border-white/15 pb-4 mb-4">
                    <div>
                        <div class="font-bold text-white">{{ config('app.name') }}</div>
                        <div class="text-xs text-emerald-300">{{ $role?->label() }}</div>
                    </div>
                    <button
                        id="admin-drawer-close"
                        type="button"
                        autofocus
                        aria-label="Close menu"
                        class="rounded-lg px-2.5 py-1.5 text-xs font-semibold bg-white/10 text-white hover:bg-white/20"
                    >
                        Close
                    </button>
                </div>
                @include('admin.partials.sidebar-links', ['moduleAccess' => $computedAccess])
            </nav>
        </div>
    </dialog>

    <div class="min-h-dvh flex">
        {{-- Persistent Desktop Sidebar --}}
        <aside class="hidden lg:flex lg:w-72 lg:flex-col lg:fixed lg:inset-y-0 bg-emerald-950 text-white border-r border-emerald-900">
            <div class="p-6 border-b border-white/10">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 text-white no-underline">
                    <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-400/20 border border-emerald-300/30 text-emerald-200 font-bold" aria-hidden="true">RE</span>
                    <div>
                        <div class="font-bold tracking-tight text-sm">{{ config('app.name') }}</div>
                        <div class="text-xs text-emerald-300">{{ $role?->label() }} Panel</div>
                    </div>
                </a>
            </div>

            <nav class="flex-1 overflow-y-auto p-4" aria-label="Staff Navigation">
                @include('admin.partials.sidebar-links', ['moduleAccess' => $computedAccess])
            </nav>

            <div class="p-4 border-t border-white/10 text-xs text-slate-300 space-y-2">
                <div class="font-semibold text-white truncate">{{ $user?->name }}</div>
                <div class="truncate text-slate-400">{{ $user?->email }}</div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="mt-2 w-full rounded-lg bg-white/10 px-3 py-2 text-left text-xs font-semibold text-amber-200 hover:bg-white/20 cursor-pointer">
                        Sign Out
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Content Area --}}
        <div class="flex-1 lg:pl-72 flex flex-col min-w-0">
            <header class="sticky top-0 z-20 bg-white border-b border-slate-200 px-4 sm:px-8 py-3.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <button
                        id="admin-drawer-open"
                        type="button"
                        aria-label="Open navigation menu"
                        aria-expanded="false"
                        aria-controls="admin-drawer"
                        class="lg:hidden rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                    >
                        Menu
                    </button>
                    <div>
                        <h1 class="text-base sm:text-lg font-bold text-slate-900">@yield('page-title', 'Operations Dashboard')</h1>
                        <p class="text-xs text-slate-500 hidden sm:block">@yield('page-subtitle', 'Unified command center for Projects, Sales, Associates & Finance')</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-900">
                        {{ $configurationStatus ?? 'NEEDS_CONFIGURATION' }}
                    </span>
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">
                        {{ $role?->label() }}
                    </span>
                    <a href="{{ route('landing') }}" class="text-xs font-semibold text-slate-600 hover:text-slate-900">
                        Public Site
                    </a>
                </div>
            </header>

            <main class="flex-1 p-4 sm:p-8 max-w-7xl w-full mx-auto">
                @yield('content')
            </main>
        </div>
    </div>

    <div class="toast-region" role="region" aria-label="Notifications">
        @if (session('toast'))
            <x-ui.toast
                :type="session('toast.type', 'info')"
                :message="session('toast.message')"
            />
        @endif
    </div>

    <p class="visually-hidden">Screen reader announcements</p>
    <div id="sr-notifications" class="visually-hidden" aria-live="polite"></div>
</body>
</html>
