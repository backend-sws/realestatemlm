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
    {{-- Top Indian Emerald Contact & Hours Strip --}}
    <div class="bg-[#034F2F] text-white text-xs">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                @if (! empty($siteBrand['phone']))
                    <a href="tel:{{ preg_replace('/\s+/', '', $siteBrand['phone']) }}" class="font-semibold text-[#FDE68A] hover:text-white transition">
                        Call: {{ $siteBrand['phone'] }}
                    </a>
                @endif
                @if (! empty($siteBrand['email']))
                    <a href="mailto:{{ $siteBrand['email'] }}" class="hidden sm:inline text-emerald-100 hover:text-white transition">
                        {{ $siteBrand['email'] }}
                    </a>
                @endif
                <span class="hidden md:inline text-emerald-200/90">
                    {{ $siteBrand['hours'] ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST' }}
                </span>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 font-medium">
                <a href="{{ route('public.projects') }}" class="text-emerald-100 hover:text-white transition">Approved Layouts</a>
                <a href="{{ route('public.contact') }}" class="font-bold text-[#FDE68A] hover:text-white transition">Schedule Site Visit →</a>
            </div>
        </div>
    </div>

    {{-- Crisp White Sticky Navbar with Saffron Top Stripe --}}
    <header class="site-header sticky top-0 z-30">
        <div class="header-inner">
            <a class="text-[#001935] no-underline flex items-center gap-2.5 sm:gap-3 min-w-0" href="{{ route('landing') }}">
                @if (! empty($siteBrand['logo_url']))
                    <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" style="height: 44px; max-height: 44px; width: auto; max-width: 150px; object-fit: contain; flex-shrink: 0;" class="h-10 sm:h-11 w-auto max-w-[130px] sm:max-w-[150px] shrink-0 object-contain rounded-sm">
                @else
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-[#034F2F] to-[#009966] text-white font-display font-bold tracking-wider text-sm shadow-xs" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                @endif
                <span class="flex flex-col leading-tight min-w-0">
                    <span class="font-display font-bold tracking-wide text-xs sm:text-base uppercase text-[#001935] break-words">{{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}</span>
                    <span class="text-[10px] font-semibold uppercase tracking-[0.14em] text-[#009966] mt-0.5 break-words">{{ $siteBrand['tagline'] ?? 'Plots & Residential Townships' }}</span>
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
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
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
                    <li>
                        <a href="{{ route('public.about') }}" @if (request()->routeIs('public.about')) aria-current="page" @endif>
                            About Us
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.projects') }}" @if (request()->routeIs('public.projects')) aria-current="page" @endif>
                            Plots &amp; Projects
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.gallery') }}" @if (request()->routeIs('public.gallery')) aria-current="page" @endif>
                            Gallery
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.faq') }}" @if (request()->routeIs('public.faq')) aria-current="page" @endif>
                            FAQ &amp; Guide
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('public.contact') }}" @if (request()->routeIs('public.contact')) aria-current="page" @endif>
                            Contact
                        </a>
                    </li>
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
                                    My Portal
                                </a>
                            </li>
                        @endif
                        <li>
                            <form method="POST" action="{{ route('logout') }}" class="block">
                                @csrf
                                <button type="submit" class="w-full text-start px-3 py-2 text-xs font-semibold uppercase tracking-wider text-red-700 hover:bg-red-50 rounded-md cursor-pointer">
                                    Logout
                                </button>
                            </form>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif class="nav-cta-outline sm:ml-2">
                                Login
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('public.contact') }}" class="nav-cta-solid sm:ml-1">
                                Book Site Visit
                            </a>
                        </li>
                    @endauth
                </ul>
            </nav>
        </div>
    </header>

    <main class="flex-1 w-full min-w-0">
        @if (session('status') || session('success') || session('error') || $errors->any())
            <div class="max-w-[84rem] mx-auto px-4 sm:px-8 pt-4">
                @include('partials.flash-alerts')
            </div>
        @endif
        @yield('content')
    </main>

    {{-- Deep Forest Green Indian Footer --}}
    <footer class="bg-[#034F2F] text-white border-t-4 border-[#EC7308]">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-14 grid gap-10 sm:grid-cols-2 lg:grid-cols-12 text-sm">
            <div class="lg:col-span-4 space-y-4">
                <div class="flex items-center gap-3">
                    @if (! empty($siteBrand['logo_url']))
                        <img src="{{ $siteBrand['logo_url'] }}" alt="{{ $siteBrand['name'] }} Logo" style="height: 44px; max-height: 44px; width: auto; max-width: 140px; object-fit: contain; flex-shrink: 0;" class="h-11 w-auto max-w-[140px] object-contain rounded-sm bg-white p-1">
                    @else
                        <span class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-[#EC7308] text-white font-display font-bold tracking-wider text-sm" aria-hidden="true">{{ $siteBrand['initials'] ?? 'RE' }}</span>
                    @endif
                    <div>
                        <div class="font-display font-bold tracking-wider uppercase text-sm text-white">{{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}</div>
                        <div class="text-[11px] font-medium uppercase tracking-[0.14em] text-[#6EE7B7]">{{ $siteBrand['tagline'] ?? 'Verified Residential & Farmhouse Plots' }}</div>
                    </div>
                </div>
                <p class="text-xs leading-relaxed text-emerald-100/90 max-w-sm">
                    {{ (isset($contents) ? $contents->get('footer')?->body : null) ?? 'Trusted residential, villa, and farmhouse plot developments featuring clear legal titles, wide paved boulevards, green parks, and transparent buyer documentation.' }}
                </p>

                @if (! empty($siteBrand['social_links']))
                    @php
                        $socialPlatforms = \App\Models\CompanySettings::socialPlatforms();
                    @endphp
                    <div class="pt-1 space-y-2">
                        <div class="text-[11px] font-display font-bold uppercase tracking-wider text-[#6EE7B7]">Connect With Us</div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            @foreach ($siteBrand['social_links'] as $platformKey => $socialUrl)
                                @php
                                    $platformLabel = $socialPlatforms[$platformKey]['label'] ?? ucfirst($platformKey);
                                @endphp
                                <a
                                    href="{{ $socialUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    aria-label="{{ $platformLabel }}"
                                    title="{{ $platformLabel }}"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-white/20 bg-white/10 text-emerald-50 hover:bg-[#EC7308] hover:border-[#EC7308] hover:text-white transition"
                                >
                                    <x-ui.social-icon :platform="$platformKey" class="h-4 w-4" />
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <div class="lg:col-span-3 space-y-4">
                <h2 class="font-display font-bold text-sm uppercase tracking-wider text-[#6EE7B7]">Quick Links</h2>
                <ul class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs text-emerald-50">
                    <li><a href="{{ route('landing') }}" class="hover:text-[#FDE68A] transition">Home</a></li>
                    <li><a href="{{ route('public.about') }}" class="hover:text-[#FDE68A] transition">About Us</a></li>
                    <li><a href="{{ route('public.projects') }}" class="hover:text-[#FDE68A] transition">Plots &amp; Projects</a></li>
                    <li><a href="{{ route('public.gallery') }}" class="hover:text-[#FDE68A] transition">Gallery</a></li>
                    <li><a href="{{ route('public.faq') }}" class="hover:text-[#FDE68A] transition">FAQ &amp; Guide</a></li>
                    <li><a href="{{ route('public.contact') }}" class="hover:text-[#FDE68A] transition">Contact Us</a></li>
                    <li><a href="{{ route('login') }}" class="hover:text-[#FDE68A] transition">Customer / Login</a></li>
                    <li><a href="{{ route('customer.register') }}" class="hover:text-[#FDE68A] transition">Buyer Sign Up</a></li>
                </ul>
            </div>

            <div class="lg:col-span-2 space-y-4">
                <h2 class="font-display font-bold text-sm uppercase tracking-wider text-[#6EE7B7]">Buyer Policies</h2>
                <ul class="space-y-2.5 text-xs text-emerald-50">
                    <li><a href="{{ route('policy.privacy') }}" class="hover:text-[#FDE68A] transition">Privacy Policy</a></li>
                    <li><a href="{{ route('policy.terms') }}" class="hover:text-[#FDE68A] transition">Terms of Service</a></li>
                    <li><a href="{{ route('policy.refund') }}" class="hover:text-[#FDE68A] transition">Refund &amp; Cancellation</a></li>
                    <li><a href="{{ route('public.faq') }}" class="hover:text-[#FDE68A] transition">Buyer Guide &amp; FAQs</a></li>
                </ul>
            </div>

            <div class="lg:col-span-3 space-y-4">
                <h2 class="font-display font-bold text-sm uppercase tracking-wider text-[#6EE7B7]">Office &amp; Helpline</h2>
                <div class="text-xs text-emerald-50 space-y-2 leading-relaxed">
                    @if (! empty($siteBrand['address']))
                        <div><strong class="text-white">Office:</strong> {{ $siteBrand['address'] }}</div>
                    @endif
                    @if (! empty($siteBrand['phone']))
                        <div><strong class="text-white">Phone:</strong> <a href="tel:{{ preg_replace('/\s+/', '', $siteBrand['phone']) }}" class="text-[#FDE68A] hover:underline">{{ $siteBrand['phone'] }}</a></div>
                    @endif
                    @if (! empty($siteBrand['email']))
                        <div><strong class="text-white">Email:</strong> <a href="mailto:{{ $siteBrand['email'] }}" class="hover:underline">{{ $siteBrand['email'] }}</a></div>
                    @endif
                    <div><strong class="text-white">Hours:</strong> {{ $siteBrand['hours'] ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST' }}</div>
                </div>
            </div>
        </div>

        <div class="border-t border-white/15 bg-[#023B23]">
            <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-4 flex flex-wrap items-center justify-between gap-3 text-xs text-emerald-100/90">
                <span>© {{ date('Y') }} {{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}. All rights reserved.</span>
                <span>
                    Website Developed by
                    <a href="https://startupwebsupport.com/" target="_blank" rel="noopener noreferrer" class="font-semibold text-[#FDE68A] hover:underline">
                        StartupWebSupport
                    </a>
                </span>
            </div>
        </div>
    </footer>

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
</body>
</html>
