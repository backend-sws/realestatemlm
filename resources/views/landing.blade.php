@extends('layouts.app')

@section('title', ($siteBrand['name'] ?? 'Deoghar Plots') . ' — Deoghar Branch Residential, Commercial & Farmhouse Plots')

@section('content')
    @php
        $hero = $contents->get('hero');
        $welcome = $contents->get('home_welcome');
        $advisory = $contents->get('advisory');
        $launch = $contents->get('launch_spotlight');
        $heroImage = $hero?->meta['image'] ?? ($hero?->meta['hero_image'] ?? 'images/hero-deoghar-township.jpg');
        $welcomeImage = $welcome?->meta['image'] ?? 'images/deoghar-plots-avenue.jpg';
        $welcomeInsetImage = $welcome?->meta['inset_image'] ?? 'images/deoghar-park-amenities.jpg';
        $launchImage = $launch?->meta['image'] ?? 'images/deoghar-hills-township.jpg';
        $launchHighlights = $launch?->meta['highlights'] ?? [
            'Minutes From Deoghar Airport & AIIMS',
            '40ft & 30ft Paved Black-Top Avenues',
            'Boundary Pillars & Solar Streetlights',
            'Instant Digital Receipt & Clear Registry',
        ];
    @endphp

    {{-- 1. Deoghar Branch Modern Split Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-[#023822] via-[#034F2F] to-[#001935] text-white">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 pt-10 pb-16 sm:pt-14 sm:pb-20 lg:py-20">
            <div class="grid gap-10 lg:grid-cols-12 items-center">
                <div class="lg:col-span-6 space-y-5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-2 rounded-full bg-[#EC7308] px-3.5 py-1 text-[11px] font-display font-bold uppercase tracking-[0.14em] text-white shadow-xs">
                            {{ $hero?->eyebrow ?? 'Deoghar Branch • Verified Clear-Title Plots' }}
                        </span>
                        <span class="inline-flex items-center rounded-full bg-white/10 border border-white/20 px-3 py-1 text-[11px] font-semibold text-emerald-100">
                            Deoghar, Jharkhand
                        </span>
                    </div>

                    <h1 class="font-display font-bold text-3xl sm:text-5xl leading-[1.12] text-white">
                        {{ $hero?->title ?? 'Own a Clear-Title Plot in Growing Deoghar' }}
                    </h1>

                    <p class="text-xs sm:text-sm font-semibold uppercase tracking-wider text-[#FDE68A]">
                        {{ $hero?->subtitle ?? 'Deoghar Airport (Kunda) • Jasidih Road • AIIMS Belt • Trikut Hills' }}
                    </p>

                    <p class="text-sm sm:text-base text-emerald-50/95 leading-relaxed max-w-xl">
                        {{ $hero?->body ?? 'Explore well-demarcated plotted townships across Deoghar, Jharkhand — minutes from Deoghar Airport, AIIMS, and Jasidih Junction, complete with 40ft & 30ft black-top roads, landscaped parks, and transparent registry.' }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="{{ $hero?->cta_url ?? route('public.projects') }}" class="inline-flex items-center justify-center rounded-lg bg-[#D95F02] hover:bg-[#FF8700] px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.12em] text-white shadow-md transition">
                            {{ $hero?->cta_label ?? 'Explore Deoghar Plots' }} →
                        </a>
                        <a href="{{ route('public.contact') }}" class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.12em] text-[#001935] hover:bg-[#EAF7F0] transition">
                            Book Free Site Visit
                        </a>
                    </div>

                    <div class="grid grid-cols-3 gap-3 pt-4 border-t border-white/15 max-w-xl text-xs">
                        <div class="rounded-xl bg-white/10 px-3 py-2.5">
                            <div class="font-display font-bold text-[#6EE7B7]">10–15 Min</div>
                            <div class="text-[11px] text-emerald-100/90 mt-0.5">Airport &amp; AIIMS Access</div>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2.5">
                            <div class="font-display font-bold text-[#FDE68A]">40ft / 30ft</div>
                            <div class="text-[11px] text-emerald-100/90 mt-0.5">Paved Black-Top Roads</div>
                        </div>
                        <div class="rounded-xl bg-white/10 px-3 py-2.5">
                            <div class="font-display font-bold text-[#6EE7B7]">100% Clear</div>
                            <div class="text-[11px] text-emerald-100/90 mt-0.5">Title &amp; Plot Lock</div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-6">
                    <div class="relative rounded-2xl overflow-hidden border-4 border-white/20 shadow-2xl bg-[#001935]">
                        <img
                            src="{{ asset($heroImage) }}"
                            alt="Grand entrance gateway and wide paved township road in Deoghar, Jharkhand"
                            fetchpriority="high"
                            width="1280"
                            height="720"
                            class="w-full aspect-[16/10] object-cover block"
                        >
                        <div class="bg-[#001935]/90 backdrop-blur-xs px-4 sm:px-5 py-3.5 flex flex-wrap items-center justify-between gap-3 border-t border-white/15 text-xs">
                            <div>
                                <div class="font-display font-bold text-white">Deoghar Branch Live Townships</div>
                                <div class="text-[11px] text-emerald-200">Daily guided family site visits available</div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="rounded-full bg-[#009966]/25 border border-[#6EE7B7]/40 px-3 py-1 font-bold text-[#6EE7B7]">
                                    {{ $plotCorridors->count() }} Corridors
                                </span>
                                <span class="rounded-full bg-[#EC7308]/25 border border-[#FDE68A]/40 px-3 py-1 font-bold text-[#FDE68A]">
                                    {{ max($allProjects->count(), 3) }} Projects
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Elevated Quick Deoghar Plot Finder Strip --}}
    <section class="relative z-10 bg-white border-b border-[#001935]/10 py-8">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <search>
                <form method="GET" action="{{ route('public.projects') }}#available-plots-list" class="-mt-12 sm:-mt-14 rounded-2xl border border-[#001935]/15 bg-white p-4 sm:p-6 grid gap-4 md:grid-cols-4 items-end shadow-lg">
                    <div>
                        <label for="home-finder-project" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Deoghar Township / Project</label>
                        <select id="home-finder-project" name="project_id" class="form-control">
                            <option value="">All Deoghar Projects</option>
                            @foreach ($allProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }} ({{ $proj->available_plots_count }} open)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="home-finder-area" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Plot No / Deoghar Belt</label>
                        <input id="home-finder-area" type="search" name="search" placeholder="e.g. A-1, Jasidih, Airport..." class="form-control">
                    </div>
                    <div>
                        <label for="home-finder-size" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Plot Size</label>
                        <select id="home-finder-size" name="size" class="form-control">
                            <option value="">Any Plot Size</option>
                            @foreach ($plotDimensionOptions as $opt)
                                <option value="{{ $opt->value }}">{{ $opt->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-[#034F2F] hover:bg-[#007A52] px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.14em] text-white transition cursor-pointer min-h-[48px]">
                        Search Deoghar Plots →
                    </button>
                </form>
            </search>

            {{-- Deoghar Branch Connectivity Highlights --}}
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl border border-emerald-200/80 bg-[#EAF7F0]/60 px-4 py-3.5 flex items-start gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#034F2F] text-white font-display text-xs font-bold">01</span>
                    <div>
                        <div class="font-display font-bold text-xs text-[#001935]">Deoghar Airport (Kunda)</div>
                        <p class="text-[11px] text-[#52606D] mt-0.5">Quick highway connectivity along Kunda Airport Link corridor.</p>
                    </div>
                </div>
                <div class="rounded-xl border border-orange-200/80 bg-[#FFF7ED] px-4 py-3.5 flex items-start gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#D95F02] text-white font-display text-xs font-bold">02</span>
                    <div>
                        <div class="font-display font-bold text-xs text-[#001935]">AIIMS Deoghar Belt</div>
                        <p class="text-[11px] text-[#52606D] mt-0.5">Prime residential &amp; commercial appreciation zone near Sarawan.</p>
                    </div>
                </div>
                <div class="rounded-xl border border-emerald-200/80 bg-[#EAF7F0]/60 px-4 py-3.5 flex items-start gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#009966] text-white font-display text-xs font-bold">03</span>
                    <div>
                        <div class="font-display font-bold text-xs text-[#001935]">Jasidih Junction Link</div>
                        <p class="text-[11px] text-[#52606D] mt-0.5">Easy rail &amp; NH access via Deoghar–Jasidih main road.</p>
                    </div>
                </div>
                <div class="rounded-xl border border-orange-200/80 bg-[#FFF7ED] px-4 py-3.5 flex items-start gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-[#001935] text-white font-display text-xs font-bold">04</span>
                    <div>
                        <div class="font-display font-bold text-xs text-[#001935]">Trikut &amp; Tapovan Hills</div>
                        <p class="text-[11px] text-[#52606D] mt-0.5">Clean air, serene greenery &amp; stone-demarcated villa plots.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 3. Deoghar Branch Showcase Section (Dual-Image Mint Band) --}}
    <section class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 space-y-4">
                <div class="rounded-2xl overflow-hidden border-4 border-white shadow-lg">
                    <img
                        src="{{ asset($welcomeImage) }}"
                        alt="{{ $welcome?->title ?? 'Aerial view of demarcated Deoghar residential plots with wide paved roads' }}"
                        loading="lazy"
                        width="1000"
                        height="650"
                        class="w-full aspect-[16/10] object-cover"
                    >
                </div>
                <div class="grid grid-cols-2 gap-4">
                    <div class="rounded-xl overflow-hidden border-2 border-white shadow-md">
                        <img
                            src="{{ asset($welcomeInsetImage) }}"
                            alt="Landscaped jogging park and family gazebo inside Deoghar township"
                            loading="lazy"
                            width="640"
                            height="360"
                            class="w-full aspect-[16/10] object-cover"
                        >
                    </div>
                    <div class="rounded-xl bg-[#034F2F] text-white p-4 flex flex-col justify-center">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#FDE68A]">On-Site Progress</div>
                        <div class="font-display font-bold text-sm sm:text-base mt-1">Ready Demarcation &amp; Paved Roads</div>
                        <p class="text-[11px] text-emerald-100/90 mt-1">Visit physical pillars, corner plots &amp; park zones before you book.</p>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-6 space-y-5">
                <p class="eyebrow">{{ $welcome?->eyebrow ?? 'Welcome To Deoghar Branch' }}</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935] leading-tight">
                    {{ $siteBrand['name'] ?? config('app.name', 'Deoghar Plots') }} — <span class="text-[#009966]">Deoghar Branch</span>
                </h2>
                @if ($welcome?->title)
                    <div class="text-sm font-semibold text-[#C25500]">{{ $welcome->title }}</div>
                @endif
                <p class="text-sm sm:text-base text-[#2D3748] leading-relaxed">
                    {{ $welcome?->body ?? 'Our Deoghar Branch brings clear-title residential, commercial, and scenic hillside plots along Deoghar’s fastest-appreciating corridors — Kunda Airport Link Road, Jasidih Express Belt, AIIMS Deoghar, and Trikut-Tapovan.' }}
                </p>
                <p class="text-sm text-[#52606D] leading-relaxed">
                    {{ $advisory?->body ?? 'From your first guided site tour in Deoghar to final Jharkhand registry handover, every rupee paid is backed by verified installment receipts and lock-safe plot allotment.' }}
                </p>
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="{{ $welcome?->cta_url ?? route('public.about') }}" class="inline-flex items-center rounded-lg border-2 border-[#001935] px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#001935] hover:text-white transition">
                        {{ $welcome?->cta_label ?? 'Read About Deoghar Branch' }} →
                    </a>
                    <a href="{{ route('public.projects') }}" class="inline-flex items-center rounded-lg bg-[#D95F02] px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#C25500] transition">
                        Browse Available Plots
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Featured Deoghar Township Launch (Saffron Split Showcase) --}}
    <section class="bg-white py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <div class="grid lg:grid-cols-12 rounded-2xl overflow-hidden shadow-lg border border-[#001935]/10">
                <div class="lg:col-span-6 relative bg-slate-100 min-h-[280px] sm:min-h-[340px] lg:min-h-full overflow-hidden">
                    <img
                        src="{{ asset($launchImage) }}"
                        alt="{{ $launch?->title ?? 'Trikut Green Enclave Deoghar' }}"
                        loading="lazy"
                        style="width: 100%; height: 100%; inline-size: 100%; block-size: 100%; object-fit: cover;"
                        class="w-full h-full lg:absolute lg:inset-0 object-cover block"
                    >
                </div>

                <div class="lg:col-span-6 saffron-cta-band text-white p-6 sm:p-10 lg:p-12 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <span class="inline-flex rounded-full bg-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                            {{ $launch?->eyebrow ?? 'Deoghar Featured Launch' }}
                        </span>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl leading-snug">
                            {{ $launch?->title ?? 'Trikut Green Enclave — Deoghar' }}
                        </h2>
                        <p class="text-sm text-orange-50 leading-relaxed italic">
                            {{ $launch?->body ?? 'Signature gated plotted township near Deoghar Airport & Trikut corridor featuring a sandstone entrance arch, 40ft & 30ft wide avenues, solar streetlights, community park, and clear title registry.' }}
                        </p>

                        <div class="grid sm:grid-cols-2 gap-2.5 text-xs pt-1">
                            @foreach ($launchHighlights as $highlight)
                                <div class="flex items-center gap-2 rounded-lg bg-white/15 px-3 py-2 font-medium">
                                    <span aria-hidden="true">✓</span>
                                    <span>{{ $highlight }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-3 border-t border-white/25 pt-4 text-xs">
                        @if (! empty($siteBrand['phone']))
                            <div><strong>Deoghar Site Visit Helpline:</strong> {{ $siteBrand['phone'] }}</div>
                        @endif
                        @if (! empty($siteBrand['address']))
                            <div><strong>Branch Address:</strong> {{ $siteBrand['address'] }}</div>
                        @endif
                        <div class="flex flex-wrap gap-3 pt-2">
                            <a href="{{ route('public.contact') }}" class="rounded-lg bg-white px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#EAF7F0] transition">
                                Book Deoghar Site Visit
                            </a>
                            <a href="{{ route('public.projects') }}" class="rounded-lg border-2 border-white px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-white hover:text-[#001935] transition">
                                View All Projects
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. Latest Plotted Projects & Live Plot Inventory Preview --}}
    <section id="featured-projects" class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Active Townships</p>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                        Latest <span class="text-[#009966]">Deoghar Plotted Projects</span>
                    </h2>
                    <p class="text-sm text-[#52606D]">Clear-title residential, commercial, and farmhouse plot communities ready for your Deoghar site visit.</p>
                </div>
                <a href="{{ route('public.projects') }}" class="inline-flex items-center rounded-lg bg-[#034F2F] px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#007A52] transition">
                    View All Projects &amp; Plots →
                </a>
            </div>

            <div class="grid gap-7 md:grid-cols-3">
                @if ($liveFeaturedProjects->isNotEmpty())
                    @foreach ($liveFeaturedProjects->take(3) as $project)
                        <article class="group rounded-2xl overflow-hidden bg-white border border-[#001935]/12 shadow-sm hover:shadow-md transition flex flex-col">
                            <a href="{{ route('public.projects.show', $project) }}" class="block relative overflow-hidden">
                                <img
                                    src="{{ asset($project->cover_image_path ?? 'images/deoghar-plots-avenue.jpg') }}"
                                    alt="{{ $project->name }}"
                                    loading="lazy"
                                    width="800"
                                    height="500"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-500"
                                >
                                <span class="absolute top-3 right-3 rounded-full bg-[#D95F02] px-3 py-1 text-[11px] font-bold text-white shadow-xs">
                                    {{ $project->available_plots_count }} Plots Available
                                </span>
                            </a>
                            <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#009966]">
                                        {{ $project->project_code }} • Deoghar Township
                                    </div>
                                    <h3 class="font-display font-bold text-lg text-[#001935]">
                                        <a href="{{ route('public.projects.show', $project) }}" class="hover:text-[#034F2F] transition">{{ $project->name }}</a>
                                    </h3>
                                    <p class="text-xs text-[#52606D]">{{ $project->location }}</p>
                                </div>
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <a href="{{ route('public.projects', ['project_id' => $project->id]) }}" class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] transition">
                                        See Available Plots →
                                    </a>
                                    <a href="{{ route('public.contact', ['area' => $project->location]) }}" class="rounded-md bg-[#EAF7F0] px-3 py-1.5 text-[11px] font-bold text-[#034F2F] hover:bg-[#034F2F] hover:text-white transition">
                                        Site Visit
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                @else
                    @foreach ($featuredProjects->take(3) as $index => $project)
                        <article class="group rounded-2xl overflow-hidden bg-white border border-[#001935]/12 shadow-sm hover:shadow-md transition flex flex-col">
                            <div class="relative overflow-hidden">
                                <img
                                    src="{{ asset($project->image_path ?? 'images/deoghar-plots-avenue.jpg') }}"
                                    alt="{{ $project->title }}"
                                    loading="lazy"
                                    width="800"
                                    height="500"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-500"
                                >
                                <span class="absolute top-3 right-3 rounded-full bg-[#D95F02] px-3 py-1 text-[11px] font-bold text-white shadow-xs">
                                    Deoghar Featured
                                </span>
                            </div>
                            <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#009966]">DGH-0{{ $index + 1 }}</div>
                                    <h3 class="font-display font-bold text-lg text-[#001935]">{{ $project->title }}</h3>
                                    @if ($project->subtitle)
                                        <p class="text-xs font-medium text-[#52606D]">{{ $project->subtitle }}</p>
                                    @endif
                                    @if ($project->body)
                                        <p class="text-xs text-[#52606D]">{{ $project->body }}</p>
                                    @endif
                                </div>
                                <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                    <a href="{{ route('public.projects') }}" class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] transition">Explore Plots →</a>
                                    <a href="{{ route('public.contact') }}" class="rounded-md bg-[#EAF7F0] px-3 py-1.5 text-[11px] font-bold text-[#034F2F]">Book Visit</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    {{-- 6. Deoghar Site Gallery Preview (Clickable Lightbox) --}}
    @if ($galleryItems->isNotEmpty())
        <section class="bg-white py-16 sm:py-20 border-b border-[#001935]/10">
            <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div class="space-y-2 max-w-xl">
                        <p class="eyebrow">Real Site Glimpses</p>
                        <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                            Deoghar <span class="text-[#009966]">Site Gallery</span>
                        </h2>
                        <p class="text-sm text-[#52606D]">Inspect paved roads, corner plot layouts, entrance arches, community parks, and farmhouse enclaves across Deoghar.</p>
                    </div>
                    <a href="{{ route('public.gallery') }}" class="more-link">Open Full Gallery →</a>
                </div>

                <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($galleryItems->take(6) as $item)
                        <figure class="group rounded-2xl border border-[#001935]/12 bg-[#FAFDFB] overflow-hidden shadow-2xs hover:shadow-md transition">
                            <button
                                type="button"
                                data-gallery-src="{{ asset($item->image_path ?? 'images/hero-deoghar-township.jpg') }}"
                                data-gallery-title="{{ $item->title }}{{ $item->subtitle ? ' — ' . $item->subtitle : '' }}"
                                class="block w-full text-left cursor-pointer"
                            >
                                <div class="overflow-hidden">
                                    <img
                                        src="{{ asset($item->image_path ?? 'images/hero-deoghar-township.jpg') }}"
                                        alt="{{ $item->title }}"
                                        loading="lazy"
                                        width="800"
                                        height="500"
                                        class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-500"
                                    >
                                </div>
                                <figcaption class="p-4 border-t border-slate-100">
                                    <div class="font-display font-bold text-sm text-[#001935]">{{ $item->title }}</div>
                                    @if ($item->subtitle)
                                        <div class="text-xs text-[#009966] font-medium mt-0.5">{{ $item->subtitle }}</div>
                                    @endif
                                </figcaption>
                            </button>
                        </figure>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Amenities: Rejuvenating Life (4x2 Warm Peach-Gradient Grid) --}}
    <section class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <p class="eyebrow">Deoghar Township Lifestyle</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                    Amenities: <span class="text-[#009966]">Rejuvenating Life</span>
                </h2>
                <p class="text-sm text-[#52606D]">Planned across our Deoghar townships with wide black-top roads, green parks, solar street lighting, and gated safety.</p>
            </div>

            @php
                $amenities = [
                    ['01', '40ft & 30ft Paved Roads', 'Wide black-top avenues with kerb stones and solar street lights.', 'bg-[#034F2F]'],
                    ['02', 'Stone Plot Demarcation', 'Every residential & commercial corner plot pre-marked with boundary pillars.', 'bg-[#D95F02]'],
                    ['03', 'Meditation & Yoga Lawn', 'Peaceful morning walking tracks and shaded landscaped garden.', 'bg-[#009966]'],
                    ['04', 'Senior Citizen Sit-Out', 'Calm seating gazebos and green pathways for families and elders.', 'bg-[#001935]'],
                    ['05', 'Kids Play Park', 'Dedicated children play zone and open outdoor family lawn.', 'bg-[#D95F02]'],
                    ['06', 'Gated 24×7 Security', 'Grand sandstone entrance arch with perimeter wall and guarded entry.', 'bg-[#034F2F]'],
                    ['07', 'Drainage & Water Line', 'Planned storm-water drains and clean water supply provisions.', 'bg-[#009966]'],
                    ['08', 'Near Airport & AIIMS', 'Strategic connectivity to Kunda Airport, Jasidih Junction & city markets.', 'bg-[#001935]'],
                ];
            @endphp

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($amenities as [$num, $title, $desc, $badgeBg])
                    <div class="amenity-card p-6 space-y-3">
                        <span class="inline-flex h-10 w-10 items-center justify-center rounded-full {{ $badgeBg }} text-white font-display text-xs font-bold shadow-xs">
                            {{ $num }}
                        </span>
                        <h3 class="font-display font-bold text-base text-[#001935]">{{ $title }}</h3>
                        <p class="text-xs text-[#52606D] leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 8. Prime Deoghar Plot Corridors --}}
    <section id="plot-areas" class="bg-white py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Deoghar Growth Belts</p>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                        Prime <span class="text-[#009966]">Deoghar Plot Corridors</span>
                    </h2>
                    <p class="text-sm text-[#52606D]">Select any growing residential, airport, or highway commercial corridor in Deoghar to view available plots.</p>
                </div>
                <a href="{{ route('public.projects') }}" class="more-link">See All Plots →</a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plotCorridors as $corridor)
                    <article class="rounded-2xl bg-[#FAFDFB] border border-[#001935]/12 p-6 shadow-2xs hover:shadow-md transition flex flex-col justify-between gap-5">
                        <div class="space-y-2.5">
                            <div class="flex items-center justify-between gap-2 text-[11px] uppercase tracking-wider">
                                <span class="rounded-full bg-[#FFF7ED] border border-[#EC7308]/40 px-2.5 py-0.5 font-bold text-[#C25500]">{{ $corridor->tag }}</span>
                                <span class="font-semibold text-[#52606D]">{{ $corridor->size_range_label }}</span>
                            </div>
                            <h3 class="font-display font-bold text-lg text-[#001935]">{{ $corridor->name }}</h3>
                            <p class="text-xs sm:text-sm text-[#52606D] leading-relaxed">{{ $corridor->description }}</p>
                        </div>
                        <div>
                            <a href="{{ route('public.contact', ['area' => $corridor->name]) }}" class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02] transition">
                                Enquire Plots in {{ $corridor->name }} →
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 9. Green Stats Strip (Real Estate Trust Metrics Only) --}}
    <section class="bg-[#034F2F] text-white py-12">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid grid-cols-2 lg:grid-cols-4 gap-8 text-center">
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#6EE7B7]">{{ str_pad((string) $plotCorridors->count(), 2, '0', STR_PAD_LEFT) }}+</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Deoghar Plot Corridors</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#FDE68A]">{{ max($allProjects->count(), 3) }}+</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Deoghar Townships</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#6EE7B7]">100%</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Clear Legal Title &amp; Registry</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#FDE68A]">24×7</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Digital Buyer Invoice Portal</div>
            </div>
        </div>
    </section>

    {{-- 10. Client Reviews (Soft Sky-Blue Gradient Band) --}}
    <section id="testimonials" class="testimonials-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <p class="eyebrow">Happy Deoghar Plot Owners</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                    Stories from <span class="text-[#009966]">Our Families</span>
                </h2>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($testimonials as $review)
                    <blockquote class="rounded-2xl bg-white border border-[#001935]/10 p-6 sm:p-7 shadow-2xs flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="text-[#EC7308] text-sm tracking-widest" aria-label="{{ $review->rating ?? 5 }} out of 5 stars">
                                {{ str_repeat('★', (int) ($review->rating ?? 5)) }}
                            </div>
                            <p class="text-sm text-[#2D3748] leading-relaxed italic">"{{ $review->body }}"</p>
                        </div>
                        <footer class="pt-4 border-t border-slate-100 text-xs">
                            <div class="font-display font-bold text-[#009966]">{{ $review->title }}</div>
                            @if ($review->subtitle)
                                <div class="text-[#52606D] mt-0.5">{{ $review->subtitle }}</div>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 11. Quick Site Visit Callback Section + Saffron CTA Strip --}}
    <section id="callback-inquiry" class="bg-white py-16 sm:py-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 space-y-4">
                <p class="eyebrow">Book Your Deoghar Visit</p>
                <h2 class="font-display font-bold text-3xl text-[#001935]">
                    Plan Your <span class="text-[#009966]">Site Visit Today</span>
                </h2>
                <p class="text-sm text-[#52606D] leading-relaxed">
                    Tour our Deoghar townships near Jasidih Road, Airport Link, and Trikut Hills with our property advisor, inspect boundary pillars in person, and review registry paperwork.
                </p>
                <div class="rounded-xl bg-[#EAF7F0] border border-[#009966]/25 p-5 text-xs text-[#034F2F] space-y-2">
                    @if (! empty($siteBrand['phone']))
                        <div><strong>Deoghar Desk Helpline:</strong> {{ $siteBrand['phone'] }}</div>
                    @endif
                    @if (! empty($siteBrand['hours']))
                        <div><strong>Visit Hours:</strong> {{ $siteBrand['hours'] }}</div>
                    @endif
                    <div><strong>Transparency:</strong> Zero hidden charges &amp; instant digital payment receipts.</div>
                </div>
            </div>

            <div class="lg:col-span-7">
                @include('public.partials.callback-form', [
                    'sourcePage' => 'landing',
                    'plotCorridors' => $plotCorridors,
                    'plotDimensionOptions' => $plotDimensionOptions,
                    'inquiryTypeOptions' => $inquiryTypeOptions,
                ])
            </div>
        </div>
    </section>

    <section class="saffron-cta-band py-10 text-white">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-xl sm:text-2xl">Looking For A Clear-Title Residential Or Commercial Plot In Deoghar?</h2>
                <p class="text-xs sm:text-sm text-orange-50 mt-1">Explore live Deoghar plot layouts or schedule a guided family visit today.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.projects') }}" class="rounded-lg bg-white px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#EAF7F0] transition">
                    Browse Deoghar Plots
                </a>
                <a href="{{ route('public.contact') }}" class="rounded-lg bg-[#034F2F] px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#023B23] transition">
                    Book Site Visit
                </a>
            </div>
        </div>
    </section>

    @include('public.partials.gallery-lightbox')
@endsection
