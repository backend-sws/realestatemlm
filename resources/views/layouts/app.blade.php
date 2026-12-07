<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name', 'RealEstate MLM'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-[#FAF9F6] text-stone-900 antialiased flex flex-col">
    {{-- Top Subtle Editorial Compliance Strip --}}
    <div class="bg-[#F3EFE7] border-b border-[#E5DEC9] text-stone-700 text-xs">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-2 flex flex-wrap items-center justify-between gap-2">
            <p class="font-medium">
                Verified Plot Sales &amp; Cleared Brokerage Network <span class="mx-1.5 text-stone-400">•</span> RERA-Ready Documentation <span class="mx-1.5 text-stone-400">•</span> ₹0 Joining Income
            </p>
            <div class="flex items-center gap-4 font-semibold">
                <a href="{{ route('policy.rera') }}" class="hover:text-emerald-900 underline-offset-4 hover:underline">RERA Disclosure</a>
                <a href="{{ route('landing') }}#callback-inquiry" class="text-emerald-900 hover:underline underline-offset-4">Book Site Visit →</a>
            </div>
        </div>
    </div>

    {{-- Clean Light Sticky Header --}}
    <header class="site-header sticky top-0 z-30">
        <div class="header-inner">
            <a class="text-base sm:text-lg font-bold tracking-tight text-stone-900 no-underline flex items-center gap-2.5" href="{{ route('landing') }}">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-900 text-amber-100 font-bold shadow-sm" aria-hidden="true">RE</span>
                <span class="flex flex-col leading-none">
                    <span>{{ config('app.name', 'RealEstate MLM') }}</span>
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-amber-800 mt-0.5">Plot &amp; Associate Advisory</span>
                </span>
            </a>

            <nav class="site-nav" aria-label="Primary">
                <button
                    class="menu-button"
                    type="button"
                    popovertarget="site-menu"
                    popovertargetaction="toggle"
                    aria-controls="site-menu"
                >
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6" />
                        <line x1="3" y1="12" x2="21" y2="12" />
                        <line x1="3" y1="18" x2="21" y2="18" />
                    </svg>
                    <span>Menu</span>
                </button>

                <ul id="site-menu" class="site-menu" popover="auto">
                    <li>
                        <a href="{{ route('landing') }}" @if (request()->routeIs('landing')) aria-current="page" @endif>
                            Home
                        </a>
                    </li>
                    <li><a href="{{ route('landing') }}#plot-areas">Plot Areas</a></li>
                    <li><a href="{{ route('landing') }}#featured-projects">Projects</a></li>
                    <li><a href="{{ route('landing') }}#gallery">Gallery</a></li>
                    <li><a href="{{ route('landing') }}#testimonials">Testimonials</a></li>
                    <li><a href="{{ route('landing') }}#faq">FAQ</a></li>
                    @auth
                        @if (auth()->user()->canAccessAdminPanel())
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="sm:ml-1 sm:bg-emerald-900 sm:text-white sm:hover:bg-emerald-950 font-semibold">
                                    Admin Panel
                                </a>
                            </li>
                        @else
                            <li>
                                <a href="{{ route('associate.dashboard') }}" class="sm:ml-1 sm:bg-emerald-900 sm:text-white sm:hover:bg-emerald-950 font-semibold">
                                    Associate Portal
                                </a>
                            </li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-sm font-semibold text-red-700 hover:bg-red-50 cursor-pointer">
                                    Logout
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="sm:border sm:border-stone-300 sm:bg-white sm:hover:bg-stone-100">
                                Sign In
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif class="sm:ml-1 sm:bg-emerald-900 sm:text-white sm:hover:bg-emerald-950 font-semibold">
                                Join Network
                            </a>
                        </li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full">
        @yield('content')
    </main>

    {{-- Comprehensive Light Luxury Footer --}}
    <footer class="bg-[#F3EFE7] border-t border-[#E5DEC9] text-stone-700">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            <div class="space-y-4">
                <div class="flex items-center gap-2.5">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-900 text-amber-100 font-bold" aria-hidden="true">RE</span>
                    <span class="font-bold text-stone-900 text-base">{{ config('app.name', 'RealEstate MLM') }}</span>
                </div>
                <p class="text-xs leading-relaxed text-stone-600">
                    An integrated Real Estate Plot Inventory, Customer CRM, and Sponsor-Verified Associate Sales Network. Commissions are generated solely from verified plot sales and cleared brokerage.
                </p>
                <div class="text-xs text-stone-600 space-y-1">
                    <div><strong class="text-stone-800">Advisory Desk:</strong> Mon–Sat, 10:00 AM – 6:30 PM IST</div>
                    <div><strong class="text-stone-800">Compliance:</strong> RERA &amp; Direct-Selling Rules Framework</div>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-widest text-stone-900">Explore Properties</h2>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('landing') }}#plot-areas" class="hover:text-emerald-900 hover:underline">Prime Plot Areas &amp; Corridors</a></li>
                    <li><a href="{{ route('landing') }}#featured-projects" class="hover:text-emerald-900 hover:underline">Featured Plotted Townships</a></li>
                    <li><a href="{{ route('landing') }}#upcoming-launches" class="hover:text-emerald-900 hover:underline">Upcoming Launches</a></li>
                    <li><a href="{{ route('landing') }}#gallery" class="hover:text-emerald-900 hover:underline">Project &amp; Site Gallery</a></li>
                    <li><a href="{{ route('landing') }}#testimonials" class="hover:text-emerald-900 hover:underline">Client &amp; Associate Stories</a></li>
                    <li><a href="{{ route('landing') }}#callback-inquiry" class="hover:text-emerald-900 hover:underline">Schedule a Site Visit</a></li>
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-widest text-stone-900">Associate &amp; Operations</h2>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('login') }}" class="hover:text-emerald-900 hover:underline">Staff &amp; Super Admin Login</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-emerald-900 hover:underline">Register with Sponsor Code</a></li>
                    <li><a href="{{ route('landing') }}#sale-workflow" class="hover:text-emerald-900 hover:underline">12-Step Verified Sale Workflow</a></li>
                    <li><a href="{{ route('landing') }}#differential-model" class="hover:text-emerald-900 hover:underline">Differential Commission Model</a></li>
                    <li><a href="{{ route('landing') }}#slabs" class="hover:text-emerald-900 hover:underline">Rank Slabs (5%–18% Draft)</a></li>
                    <li><a href="{{ route('landing') }}#rewards" class="hover:text-emerald-900 hover:underline">Milestone Reward Catalog</a></li>
                </ul>
            </div>

            <div class="space-y-3">
                <h2 class="text-xs font-bold uppercase tracking-widest text-stone-900">Legal &amp; Policies</h2>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('policy.privacy') }}" class="hover:text-emerald-900 hover:underline">Privacy Policy &amp; Data Masking</a></li>
                    <li><a href="{{ route('policy.terms') }}" class="hover:text-emerald-900 hover:underline">Terms of Service &amp; Associate Policy</a></li>
                    <li><a href="{{ route('policy.refund') }}" class="hover:text-emerald-900 hover:underline">Refund &amp; Cancellation Policy</a></li>
                    <li><a href="{{ route('policy.rera') }}" class="hover:text-emerald-900 hover:underline">RERA &amp; Direct-Selling Disclosure</a></li>
                    <li><a href="{{ route('landing') }}#faq" class="hover:text-emerald-900 hover:underline">Frequently Asked Questions</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-[#E5DEC9] bg-[#ECE6DA]">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-xs text-stone-600">
                <span>© {{ date('Y') }} {{ config('app.name', 'RealEstate MLM') }}. All rights reserved.</span>
                <span>No joining fees, no guaranteed returns — verified plot brokerage model only.</span>
            </div>
        </div>
    </footer>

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
