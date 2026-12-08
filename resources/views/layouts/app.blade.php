<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory'))</title>
    @if (! empty($siteBrand['favicon_url']))
        <link rel="icon" href="{{ $siteBrand['favicon_url'] }}">
    @endif
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-white text-[#1f1e1c] antialiased flex flex-col">
    <x-ui.impersonation-banner />
    {{-- Top Minimalist Editorial Strip --}}
    <div class="bg-[#F7F5F1] border-b border-black/10 text-[#5F5A52] text-[11px] tracking-wide">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
            <p class="font-normal">
                Verified Plotted Developments <span class="mx-2 text-[#B8936A]">|</span> RERA Documented Workflow <span class="mx-2 text-[#B8936A]">|</span> Zero Recruitment Fees
            </p>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-medium">
                @if (! empty($siteBrand['phone']))
                    <a href="tel:{{ preg_replace('/\s+/', '', $siteBrand['phone']) }}" class="hover:text-[#161616] transition">{{ $siteBrand['phone'] }}</a>
                @endif
                @if (! empty($siteBrand['email']))
                    <a href="mailto:{{ $siteBrand['email'] }}" class="hidden sm:inline hover:text-[#161616] transition">{{ $siteBrand['email'] }}</a>
                @endif
                <a href="{{ route('policy.rera') }}" class="hover:text-[#161616] transition">RERA Disclosure</a>
                <a href="{{ route('landing') }}#callback-inquiry" class="text-[#161616] hover:text-[#8C6A43] transition">Schedule Private Tour →</a>
            </div>
        </div>
    </div>

    {{-- Clean Editorial Light Sticky Header --}}
    <header class="site-header sticky top-0 z-30">
        <div class="header-inner">
            <a class="text-stone-900 no-underline flex items-center gap-2.5 sm:gap-3 min-w-0" href="{{ route('landing') }}">
                @if (! empty($siteBrand['logo_url']))
                    <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" class="h-9 sm:h-10 w-auto max-w-[120px] sm:max-w-[140px] shrink-0 object-contain rounded-sm">
                @else
                    <span class="inline-flex h-9 w-9 sm:h-10 sm:w-10 shrink-0 items-center justify-center rounded-sm bg-[#161616] text-[#F7F5F1] font-display font-medium tracking-wider text-xs sm:text-sm" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                @endif
                <span class="flex flex-col leading-tight min-w-0">
                    <span class="font-display font-semibold tracking-wider text-xs sm:text-base uppercase text-[#161616] break-words">{{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}</span>
                    <span class="text-[9px] sm:text-[10px] font-medium uppercase tracking-[0.16em] sm:tracking-[0.2em] text-[#8C6A43] mt-0.5 break-words">{{ $siteBrand['tagline'] ?? 'Plots & Associate Partners' }}</span>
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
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
                    <li><a href="{{ route('landing') }}#plot-areas">Locations</a></li>
                    <li><a href="{{ route('landing') }}#featured-projects">Developments</a></li>
                    <li><a href="{{ route('landing') }}#gallery">Gallery</a></li>
                    <li><a href="{{ route('landing') }}#testimonials">Reviews</a></li>
                    <li><a href="{{ route('landing') }}#faq">FAQ</a></li>
                    @auth
                        @if (auth()->user()->canAccessAdminPanel())
                            <li>
                                <a href="{{ route('admin.dashboard') }}" class="nav-cta-solid sm:ml-2">
                                    Admin Panel
                                </a>
                            </li>
                        @elseif (auth()->user()->role === \App\Enums\UserRole::Customer)
                            <li>
                                <a href="{{ route('customer.dashboard') }}" class="nav-cta-solid sm:ml-2">
                                    My Plots &amp; Invoices
                                </a>
                            </li>
                        @else
                            <li>
                                <a href="{{ route('associate.dashboard') }}" class="nav-cta-solid sm:ml-2">
                                    Associate Portal
                                </a>
                            </li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="inline">
                                @csrf
                                <button type="submit" class="w-full text-start px-3 py-2 text-xs font-semibold uppercase tracking-wider text-red-700 hover:bg-red-50 cursor-pointer">
                                    Logout
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="nav-cta-outline sm:ml-2">
                                Sign In
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif class="nav-cta-solid sm:ml-1">
                                Join Network
                            </a>
                        </li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full min-w-0">
        @yield('content')
    </main>

    {{-- Comprehensive Editorial Light Footer --}}
    <footer class="bg-[#F7F5F1] border-t border-black/10 text-[#1F1E1C]">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-16 grid gap-12 sm:grid-cols-2 lg:grid-cols-12 text-sm">
            <div class="lg:col-span-4 space-y-5">
                <div class="flex items-center gap-3">
                    @if (! empty($siteBrand['logo_url']))
                        <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" class="h-10 w-auto max-w-[140px] object-contain rounded-sm">
                    @else
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-sm bg-[#161616] text-[#F7F5F1] font-display font-medium tracking-wider text-sm" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                    @endif
                    <div>
                        <div class="font-display font-semibold tracking-wider uppercase text-sm text-[#161616]">{{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}</div>
                        <div class="text-[10px] uppercase tracking-[0.18em] text-[#8C6A43]">{{ $siteBrand['tagline'] ?? 'Your Compass in Plotted Real Estate' }}</div>
                    </div>
                </div>
                <p class="text-xs leading-relaxed text-[#5F5A52] max-w-sm">
                    Dedicated residential &amp; commercial plot advisory with protected inventory, title verification, and a transparent associate commission plan backed strictly by verified sales.
                </p>
                <div class="text-xs text-[#5F5A52] space-y-1 pt-1">
                    <div><strong class="text-[#161616] font-medium">Advisory Hours:</strong> {{ $siteBrand['hours'] ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST' }}</div>
                    @if (! empty($siteBrand['phone']))
                        <div><strong class="text-[#161616] font-medium">Phone:</strong> {{ $siteBrand['phone'] }}</div>
                    @endif
                    @if (! empty($siteBrand['email']))
                        <div><strong class="text-[#161616] font-medium">Email:</strong> {{ $siteBrand['email'] }}</div>
                    @endif
                    @if (! empty($siteBrand['address']))
                        <div><strong class="text-[#161616] font-medium">Office:</strong> {{ $siteBrand['address'] }}</div>
                    @endif
                    <div><strong class="text-[#161616] font-medium">Policy Mode:</strong> Cleared Brokerage Only (5%–18% Cap)</div>
                </div>
            </div>

            <div class="lg:col-span-2 space-y-4">
                <h2 class="eyebrow">Explore</h2>
                <ul class="space-y-2.5 text-xs text-[#5F5A52]">
                    <li><a href="{{ route('landing') }}#plot-areas" class="hover:text-[#161616] transition">Plot Corridors</a></li>
                    <li><a href="{{ route('landing') }}#featured-projects" class="hover:text-[#161616] transition">Featured Plots</a></li>
                    <li><a href="{{ route('landing') }}#upcoming-launches" class="hover:text-[#161616] transition">New Launches</a></li>
                    <li><a href="{{ route('landing') }}#gallery" class="hover:text-[#161616] transition">Photo Gallery</a></li>
                    <li><a href="{{ route('landing') }}#testimonials" class="hover:text-[#161616] transition">Client Reviews</a></li>
                    <li><a href="{{ route('landing') }}#callback-inquiry" class="hover:text-[#161616] transition">Book Site Visit</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3 space-y-4">
                <h2 class="eyebrow">Associate Network</h2>
                <ul class="space-y-2.5 text-xs text-[#5F5A52]">
                    <li><a href="{{ route('login') }}" class="hover:text-[#161616] transition">Staff &amp; Super Admin Login</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-[#161616] transition">Associate Registration</a></li>
                    <li><a href="{{ route('landing') }}#sale-workflow" class="hover:text-[#161616] transition">12-Step Sale Lifecycle</a></li>
                    <li><a href="{{ route('landing') }}#differential-model" class="hover:text-[#161616] transition">Differential Payout Math</a></li>
                    <li><a href="{{ route('landing') }}#slabs" class="hover:text-[#161616] transition">Rank Slabs (Draft)</a></li>
                    <li><a href="{{ route('landing') }}#rewards" class="hover:text-[#161616] transition">Milestone Rewards</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3 space-y-4">
                <h2 class="eyebrow">Legal &amp; Governance</h2>
                <ul class="space-y-2.5 text-xs text-[#5F5A52]">
                    <li><a href="{{ route('policy.privacy') }}" class="hover:text-[#161616] transition">Privacy Policy &amp; Data Masking</a></li>
                    <li><a href="{{ route('policy.terms') }}" class="hover:text-[#161616] transition">Terms of Service &amp; Associate Policy</a></li>
                    <li><a href="{{ route('policy.refund') }}" class="hover:text-[#161616] transition">Refund &amp; Cancellation Policy</a></li>
                    <li><a href="{{ route('policy.rera') }}" class="hover:text-[#161616] transition">RERA &amp; Direct-Selling Disclosure</a></li>
                    <li><a href="{{ route('landing') }}#faq" class="hover:text-[#161616] transition">Frequently Asked Questions</a></li>
                </ul>
            </div>
        </div>

        <div class="border-t border-black/10 bg-[#EFEAE0]">
            <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-3 text-[11px] text-[#5F5A52]">
                <span>© {{ date('Y') }} {{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}. All rights reserved.</span>
                <span>Verified plot sales &amp; cleared brokerage only • ₹0 joining or recruitment commission.</span>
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
