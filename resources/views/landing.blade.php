@extends('layouts.app')

@section('title', ($settings?->company_name ?? 'RealEstate Advisory') . ' — Plotted Developments & Associate Network')

@section('content')
    @php
        $hero = $contents->get('hero');
        $advisory = $contents->get('advisory');
        $launch = $contents->get('launch_spotlight');
        $heroImage = $hero?->meta['hero_image'] ?? 'images/hero-township.jpg';
        $launchImage = $launch?->meta['image'] ?? 'images/plot-emerald-heights.jpg';
        $launchHighlights = $launch?->meta['highlights'] ?? [
            '40ft & 30ft Paved Boulevards',
            'Clubhouse & Reflecting Pool',
            'Underground Utilities & Drainage',
            'Stone-Demarcated Villa Plots',
        ];
    @endphp

    {{-- SECTION 1: Full-Bleed Architectural Editorial Hero (Dynamic from LandingContent) --}}
    <section class="relative overflow-hidden bg-[#F7F5F1] border-b border-black/10">
        <div class="lg:absolute lg:inset-y-0 lg:right-0 lg:w-[58%]">
            <img
                src="{{ asset($heroImage) }}"
                alt="Sunlit limestone entrance gateway and tree-lined avenue of a plotted residential township"
                fetchpriority="high"
                width="1280"
                height="720"
                class="w-full h-72 sm:h-96 lg:h-full object-cover"
            >
            <div class="hidden lg:block absolute inset-0 bg-gradient-to-r from-[#F7F5F1] via-[#F7F5F1]/65 to-transparent"></div>
        </div>

        <div class="relative max-w-[84rem] mx-auto px-4 sm:px-8 py-14 sm:py-24 lg:py-28">
            <div class="max-w-xl space-y-7">
                <p class="eyebrow">{{ $hero?->eyebrow ?? 'Plotted Townships • Advisory • Associate Network' }}</p>

                <h1 class="font-display font-light text-3xl sm:text-5xl lg:text-[3.45rem] leading-[1.08] text-[#161616]">
                    {{ $hero?->title ?? 'Your compass in verified plotted real estate' }}
                </h1>

                <p class="text-sm sm:text-base text-[#5F5A52] leading-relaxed max-w-lg">
                    {{ $hero?->body }}
                </p>

                <div class="flex flex-wrap items-center gap-4 pt-1">
                    <a href="{{ $hero?->cta_url ?? '#featured-projects' }}" class="inline-flex items-center justify-center rounded-sm bg-[#161616] px-7 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-white hover:bg-[#8C6A43] transition">
                        {{ $hero?->cta_label ?? 'Explore Developments' }}
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-sm border border-black/25 bg-white/90 px-7 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-[#161616] hover:bg-white transition">
                        Join as Associate
                    </a>
                </div>

                <div class="pt-2">
                    <a href="#callback-inquiry" class="more-link">
                        Schedule a private site tour
                        <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: Architectural Key Metrics Strip (Dynamic Counts) --}}
    <section class="bg-white border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 py-10 grid grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="space-y-1">
                <div class="font-display font-light text-3xl sm:text-4xl text-[#161616]">{{ str_pad((string) $plotCorridors->count(), 2, '0', STR_PAD_LEFT) }} <span class="text-sm font-medium text-[#8C6A43]">Corridors</span></div>
                <div class="text-xs text-[#5F5A52]">Curated residential &amp; commercial plot zones</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-light text-3xl sm:text-4xl text-[#161616]">12 <span class="text-sm font-medium text-[#8C6A43]">Stages</span></div>
                <div class="text-xs text-[#5F5A52]">Audited lead-to-registry sale verification</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-light text-3xl sm:text-4xl text-[#161616]">₹0 <span class="text-sm font-medium text-[#8C6A43]">Joining Fee</span></div>
                <div class="text-xs text-[#5F5A52]">Commissions strictly on cleared brokerage</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-light text-3xl sm:text-4xl text-[#161616]">5–{{ number_format((float) ($settings?->max_commission_cap ?? 18), 0) }}% <span class="text-sm font-medium text-[#8C6A43]">V1 Cap</span></div>
                <div class="text-xs text-[#5F5A52]">Transparent differential chain distribution</div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: Dynamic Plot Finder (Powered by PlotCorridor & LandingFormOption) --}}
    <section class="bg-[#F7F5F1] border-b border-black/10 py-10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <search>
                <form id="plot-finder-form" class="bg-white border border-black/10 p-6 sm:p-8 grid gap-5 md:grid-cols-4 items-end shadow-xs">
                    <div>
                        <label for="finder-area" class="eyebrow block mb-2">Growth Corridor</label>
                        <select id="finder-area" name="finder_area" class="form-control">
                            @foreach ($plotCorridors as $corridor)
                                <option value="{{ $corridor->name }}">{{ $corridor->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="finder-size" class="eyebrow block mb-2">Plot Dimension</label>
                        <select id="finder-size" name="finder_size" class="form-control">
                            @foreach ($plotDimensionOptions as $opt)
                                <option value="{{ $opt->value }}">{{ $opt->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="finder-purpose" class="eyebrow block mb-2">Advisory Intent</label>
                        <select id="finder-purpose" name="finder_purpose" class="form-control">
                            @foreach ($advisoryIntentOptions as $opt)
                                <option value="{{ $opt->value }}">{{ $opt->label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="rounded-sm bg-[#161616] px-6 py-3.5 text-xs font-display font-semibold uppercase tracking-[0.16em] text-white hover:bg-[#8C6A43] transition cursor-pointer min-h-[48px]">
                        Check Availability
                    </button>
                </form>
            </search>
        </div>
    </section>

    {{-- SECTION 4: Dynamic Prime Plot Areas --}}
    <section id="plot-areas" class="bg-white py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Growth Corridors</p>
                    <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                        Corridors where <strong class="font-semibold">we are at home</strong>
                    </h2>
                    <p class="text-sm text-[#5F5A52]">Managed directly by Super Admin and synced live with the inquiry &amp; plot finder dropdowns.</p>
                </div>
                <a href="#callback-inquiry" class="more-link">Schedule corridor tour →</a>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 border-t border-l border-black/10">
                @foreach ($plotCorridors as $index => $corridor)
                    <article class="p-5 sm:p-8 border-r border-b border-black/10 hover:bg-[#F7F5F1] transition flex flex-col justify-between gap-6">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between text-[11px] uppercase tracking-[0.14em]">
                                <span class="font-semibold text-[#8C6A43]">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }} / {{ $corridor->tag }}</span>
                                <span class="text-[#5F5A52]">{{ $corridor->size_range_label }}</span>
                            </div>
                            <h3 class="font-display font-medium text-xl text-[#161616]">{{ $corridor->name }}</h3>
                            <p class="text-xs sm:text-sm text-[#5F5A52] leading-relaxed">{{ $corridor->description }}</p>
                        </div>
                        <div>
                            <a href="#callback-inquiry" class="more-link">Enquire plots</a>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 5: Dynamic Featured Plotted Developments --}}
    <section id="featured-projects" class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Featured Portfolio</p>
                    <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                        Featured <strong class="font-semibold">plotted townships</strong>
                    </h2>
                    <p class="text-sm text-[#5F5A52]">Curated plotted communities managed from Super Admin CMS; links directly to Phase 2 plot inventory once launched.</p>
                </div>
            </div>

            <div class="grid gap-8 md:grid-cols-3">
                @if ($liveFeaturedProjects->isNotEmpty())
                    @foreach ($liveFeaturedProjects as $project)
                        <article class="group bg-white border border-black/10 flex flex-col">
                            <div class="overflow-hidden">
                                <img
                                    src="{{ asset($project->cover_image_path ?? 'images/plot-green-valley.jpg') }}"
                                    alt="{{ $project->name }}"
                                    loading="lazy"
                                    width="800"
                                    height="500"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-700"
                                >
                            </div>
                            <div class="p-7 flex-1 flex flex-col justify-between gap-6">
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between text-[11px] uppercase tracking-[0.14em]">
                                        <span class="font-semibold text-[#5F5A52]">{{ $project->project_code }}</span>
                                        <span class="font-semibold text-[#8C6A43]">{{ $project->available_plots_count }} Plots Available</span>
                                    </div>
                                    <h3 class="font-display font-medium text-xl text-[#161616]">{{ $project->name }}</h3>
                                    <p class="text-xs font-medium uppercase tracking-wider text-[#5F5A52]">{{ $project->location }}</p>
                                    <p class="text-sm text-[#5F5A52]">RERA: {{ $project->rera_number ?: $project->rera_status }}</p>
                                </div>
                                <div class="pt-5 border-t border-black/10 flex items-center justify-between">
                                    <a href="#callback-inquiry" class="more-link">Book site visit</a>
                                    <a href="{{ route('login') }}" class="text-xs font-medium text-[#5F5A52] hover:text-[#161616]">Plot Portal →</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                @else
                    @foreach ($featuredProjects as $index => $project)
                        <article class="group bg-white border border-black/10 flex flex-col">
                            <div class="overflow-hidden">
                                <img
                                    src="{{ asset($project->image_path ?? 'images/plot-green-valley.jpg') }}"
                                    alt="{{ $project->title }}"
                                    loading="lazy"
                                    width="800"
                                    height="500"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-700"
                                >
                            </div>
                            <div class="p-7 flex-1 flex flex-col justify-between gap-6">
                                <div class="space-y-2.5">
                                    <div class="flex items-center justify-between text-[11px] uppercase tracking-[0.14em]">
                                        <span class="font-semibold text-[#5F5A52]">PRJ-0{{ $index + 1 }}</span>
                                        <span class="font-semibold text-[#8C6A43]">Featured</span>
                                    </div>
                                    <h3 class="font-display font-medium text-xl text-[#161616]">{{ $project->title }}</h3>
                                    @if ($project->subtitle)
                                        <p class="text-xs font-medium uppercase tracking-wider text-[#5F5A52]">{{ $project->subtitle }}</p>
                                    @endif
                                    @if ($project->body)
                                        <p class="text-sm text-[#5F5A52]">{{ $project->body }}</p>
                                    @endif
                                </div>
                                <div class="pt-5 border-t border-black/10 flex items-center justify-between">
                                    <a href="#callback-inquiry" class="more-link">Book site visit</a>
                                    <a href="{{ route('login') }}" class="text-xs font-medium text-[#5F5A52] hover:text-[#161616]">Plot Portal →</a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                @endif
            </div>
        </div>
    </section>

    {{-- SECTION 6: Dynamic Private Advisory Desk --}}
    <section class="bg-white py-20 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-7 space-y-4">
                <p class="eyebrow">{{ $advisory?->eyebrow ?? 'Private Advisory Desk' }}</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    {{ $advisory?->title ?? 'Not found what you are looking for?' }}
                </h2>
                <p class="text-sm sm:text-base text-[#5F5A52] leading-relaxed max-w-2xl">
                    {{ $advisory?->body }}
                </p>
            </div>
            <div class="lg:col-span-5 flex lg:justify-end">
                <a href="{{ $advisory?->cta_url ?? '#callback-inquiry' }}" class="inline-flex items-center justify-center rounded-sm bg-[#161616] px-8 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-white hover:bg-[#8C6A43] transition">
                    {{ $advisory?->cta_label ?? 'Request a Private Callback' }}
                </a>
            </div>
        </div>
    </section>

    {{-- SECTION 7: Buyer & Investor Advisory Services --}}
    <section class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">For Plot Buyers</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    End-to-end <strong class="font-semibold">buyer care</strong>
                </h2>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white border border-black/10 p-7 space-y-3">
                    <div class="text-xs font-semibold tracking-[0.14em] text-[#8C6A43]">01 / DUE DILIGENCE</div>
                    <h3 class="font-display font-medium text-lg text-[#161616]">Title &amp; RERA Review</h3>
                    <p class="text-sm text-[#5F5A52] leading-relaxed">Complete project document register, promoter agreements, and applicable RERA checks prior to booking.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-3">
                    <div class="text-xs font-semibold tracking-[0.14em] text-[#8C6A43]">02 / SITE TOURS</div>
                    <h3 class="font-display font-medium text-lg text-[#161616]">Guided Plot Visits</h3>
                    <p class="text-sm text-[#5F5A52] leading-relaxed">Accompanied boundary inspection, road-width verification, and logged visit notes for every prospect.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-3">
                    <div class="text-xs font-semibold tracking-[0.14em] text-[#8C6A43]">03 / ALLOTMENT</div>
                    <h3 class="font-display font-medium text-lg text-[#161616]">Lock-Safe Booking</h3>
                    <p class="text-sm text-[#5F5A52] leading-relaxed">Instant booking protection ensures two buyers can never book the same plot at the same time.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-3">
                    <div class="text-xs font-semibold tracking-[0.14em] text-[#8C6A43]">04 / REGISTRY</div>
                    <h3 class="font-display font-medium text-lg text-[#161616]">Milestone Receipts</h3>
                    <p class="text-sm text-[#5F5A52] leading-relaxed">Installment schedule tracking, bank transfer references, and formal deed registry verification.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 8: Services for Associate Partners --}}
    <section class="bg-white py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">For Sales Partners</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Tools built for <strong class="font-semibold">trusted associates</strong>
                </h2>
            </div>

            <div class="grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
                <div class="border-t-2 border-[#B8936A] pt-5 space-y-2">
                    <h3 class="font-display font-medium text-lg text-[#161616]">Lead Ownership Shield</h3>
                    <p class="text-sm text-[#5F5A52]">Normalized mobile/email checks record first-touch ownership and protect against duplicate claims.</p>
                </div>
                <div class="border-t-2 border-[#B8936A] pt-5 space-y-2">
                    <h3 class="font-display font-medium text-lg text-[#161616]">Sponsor Genealogy Tree</h3>
                    <p class="text-sm text-[#5F5A52]">Live view of direct &amp; downline team counts, current rank %, Self Business, and Group Business.</p>
                </div>
                <div class="border-t-2 border-[#B8936A] pt-5 space-y-2">
                    <h3 class="font-display font-medium text-lg text-[#161616]">Direct &amp; Differential Pay</h3>
                    <p class="text-sm text-[#5F5A52]">Separate tracking for personal verified sales (Direct) and eligible upline differentials (Team).</p>
                </div>
                <div class="border-t-2 border-[#B8936A] pt-5 space-y-2">
                    <h3 class="font-display font-medium text-lg text-[#161616]">Auditable Statements</h3>
                    <p class="text-sm text-[#5F5A52]">Monthly payout statements showing gross commission, statutory TDS, adjustments, and bank reference.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 9: Dynamic New Township Launch Spotlight --}}
    <section id="upcoming-launches" class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-12 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 overflow-hidden border border-black/10 bg-white">
                <img
                    src="{{ asset($launchImage) }}"
                    alt="{{ $launch?->title ?? 'New Development Spotlight' }}"
                    loading="lazy"
                    width="1200"
                    height="750"
                    class="w-full aspect-[16/10] object-cover"
                >
            </div>
            <div class="lg:col-span-6 space-y-6">
                <p class="eyebrow">{{ $launch?->eyebrow ?? 'New Development' }}</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    {{ $launch?->title ?? 'Emerald Heights Phase II' }}
                </h2>
                <p class="text-sm sm:text-base text-[#5F5A52] leading-relaxed">
                    {{ $launch?->body }}
                </p>
                <div class="grid sm:grid-cols-2 gap-3 text-sm text-[#1F1E1C] pt-1">
                    @foreach ($launchHighlights as $highlight)
                        <div class="border-l-2 border-[#B8936A] pl-3">{{ $highlight }}</div>
                    @endforeach
                </div>
                <div class="pt-3">
                    <a href="{{ $launch?->cta_url ?? '#callback-inquiry' }}" class="more-link">{{ $launch?->cta_label ?? 'Register priority site visit' }} →</a>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 10: Dynamic Architectural Photo Gallery --}}
    <section id="gallery" class="bg-white py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="space-y-2">
                    <p class="eyebrow">Architectural Portfolio</p>
                    <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                        Project &amp; <strong class="font-semibold">site gallery</strong>
                    </h2>
                </div>
                <p class="text-xs text-[#5F5A52]">Select any photograph to view full resolution.</p>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleryItems as $item)
                    <figure class="group border border-black/10 bg-[#FAF9F6] overflow-hidden">
                        <button
                            type="button"
                            data-gallery-src="{{ asset($item->image_path ?? 'images/hero-township.jpg') }}"
                            data-gallery-title="{{ $item->title }}{{ $item->subtitle ? ' — ' . $item->subtitle : '' }}"
                            class="block w-full text-left cursor-pointer"
                        >
                            <div class="overflow-hidden">
                                <img
                                    src="{{ asset($item->image_path ?? 'images/hero-township.jpg') }}"
                                    alt="{{ $item->title }}"
                                    loading="lazy"
                                    width="800"
                                    height="520"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-700"
                                >
                            </div>
                            <figcaption class="p-5 bg-white border-t border-black/10">
                                <div class="font-display font-medium text-sm text-[#161616]">{{ $item->title }}</div>
                                @if ($item->subtitle)
                                    <div class="text-xs text-[#5F5A52] mt-1">{{ $item->subtitle }}</div>
                                @endif
                            </figcaption>
                        </button>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 11: Four Financial & Legal Integrity Pillars --}}
    <section class="bg-[#F7F5F1] py-20 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">Governance Standard</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Built on <strong class="font-semibold">verifiable integrity</strong>
                </h2>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">Zero Recruitment Bonus</h3>
                    <p class="text-xs sm:text-sm text-[#5F5A52] leading-relaxed">Adding members or generating referral codes creates zero commission.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">Cleared Brokerage Base</h3>
                    <p class="text-xs sm:text-sm text-[#5F5A52] leading-relaxed">Calculated strictly on received brokerage after tax and external broker shares.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">Locked Payout Records</h3>
                    <p class="text-xs sm:text-sm text-[#5F5A52] leading-relaxed">Past approved payouts never silently change; cancellations post transparent adjustment entries.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">Masked KYC &amp; Privacy</h3>
                    <p class="text-xs sm:text-sm text-[#5F5A52] leading-relaxed">PAN, bank details, and buyer documents are securely protected and access-tracked.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 12: 12-Step Verified Sale Lifecycle --}}
    <section id="sale-workflow" class="bg-white py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">Operational Flow</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    12-step <strong class="font-semibold">verified sale workflow</strong>
                </h2>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-4 border-t border-l border-black/10">
                @php
                    $steps = [
                        ['01', 'Lead Created', 'Buyer details, project interest, consent & follow-up logged.'],
                        ['02', 'Duplicate Check', 'Normalized mobile/email prevents conflicting associate claims.'],
                        ['03', 'Site Visit', 'Visit date, plot options, assigned associate & notes recorded.'],
                        ['04', 'Plot Hold', 'Time-limited reservation with automatic expiry tracking.'],
                        ['05', 'Verified Booking', 'Plot reservation lock blocks simultaneous double-booking.'],
                        ['06', 'Payment Collection', 'Installment schedule, bank references & verified receipts.'],
                        ['07', 'Registry Verification', 'Project & buyer docs, agreement & RERA checks verified.'],
                        ['08', 'Brokerage Receipt', 'Finance confirms cleared net commissionable brokerage.'],
                        ['09', 'Sale Eligibility', 'Payment, registry & brokerage milestones verified.'],
                        ['10', 'Differential Engine', 'Seller + actual upline chain calculated up to 18% cap.'],
                        ['11', 'Finance Approval', 'Finance reviews ledger, deductions & approves payout batch.'],
                        ['12', 'Payout & Audit', 'Bank reference recorded; reversals posted if cancelled.'],
                    ];
                @endphp
                @foreach ($steps as [$num, $title, $desc])
                    <div class="p-6 border-r border-b border-black/10 space-y-2">
                        <div class="text-[11px] font-display font-semibold tracking-[0.16em] text-[#8C6A43]">STEP {{ $num }}</div>
                        <h3 class="font-display font-medium text-base text-[#161616]">{{ $title }}</h3>
                        <p class="text-xs text-[#5F5A52] leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 13: Worked Differential Commission Model --}}
    <section id="differential-model" class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-12 lg:grid-cols-12 items-center">
            <div class="lg:col-span-5 space-y-5">
                <p class="eyebrow">Differential Math (Spec §6.3)</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    How differential <strong class="font-semibold">payouts work</strong>
                </h2>
                <p class="text-sm text-[#5F5A52] leading-relaxed">
                    Illustrative example: on a ₹20,00,000 plot sale with ₹40,000 cleared brokerage (2% sample), the direct seller receives their 5% rate (₹2,000) and each upline receives only the positive difference above what was already allocated below — capped strictly at 18%.
                </p>
                <div class="bg-white border border-black/10 p-5 text-xs space-y-1.5 text-[#5F5A52]">
                    <div><strong class="text-[#161616]">Total Chain Payout:</strong> ₹7,200 (18% of ₹40,000)</div>
                    <div><strong class="text-[#161616]">Retained by Company:</strong> ₹32,800 (before operating costs)</div>
                    <div><strong class="text-[#161616]">Unrelated Branches:</strong> ₹0</div>
                </div>
            </div>

            <div class="lg:col-span-7">
                <x-ui.table id="worked-example-table" caption="Illustrative Differential Payout Breakdown (₹40,000 Commissionable Base)">
                    <thead>
                        <tr>
                            <th scope="col">Chain Order</th>
                            <th scope="col">Rank Rate</th>
                            <th scope="col">Allocated Below</th>
                            <th scope="col">Differential</th>
                            <th scope="col">Payout</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><th scope="row">Direct Seller</th><td data-label="Rank Rate">5%</td><td data-label="Allocated Below">0%</td><td data-label="Differential">5%</td><td data-label="Payout" class="font-semibold text-[#1B4D3E]">₹2,000</td></tr>
                        <tr><th scope="row">Upline 1</th><td data-label="Rank Rate">13%</td><td data-label="Allocated Below">5%</td><td data-label="Differential">8%</td><td data-label="Payout" class="font-semibold text-[#1B4D3E]">₹3,200</td></tr>
                        <tr><th scope="row">Upline 2</th><td data-label="Rank Rate">13%</td><td data-label="Allocated Below">13%</td><td data-label="Differential">0%</td><td data-label="Payout">₹0</td></tr>
                        <tr><th scope="row">Uplines 3 – 7</th><td data-label="Rank Rate">14% → 18%</td><td data-label="Allocated Below">13% → 17%</td><td data-label="Differential">1% each</td><td data-label="Payout" class="font-semibold text-[#1B4D3E]">₹400 × 5</td></tr>
                    </tbody>
                </x-ui.table>
            </div>
        </div>
    </section>

    {{-- SECTION 14: Dynamic Draft Rank Slabs Matrix --}}
    <section id="slabs" class="bg-white py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="space-y-2">
                    <p class="eyebrow">Reference Slab Table</p>
                    <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                        Rank slabs &amp; <strong class="font-semibold">volume thresholds</strong>
                    </h2>
                    <p class="text-sm text-[#5F5A52]">Policy v{{ $settings?->policy_version ?? 1 }} — Rates above 18% are disabled in V1.</p>
                </div>
                <span class="border border-[#B8936A]/50 bg-[#F7F5F1] px-3.5 py-1.5 text-xs font-semibold text-[#8C6A43]">
                    {{ $rankSlabs->where('is_draft', false)->isNotEmpty() ? 'APPROVED POLICY' : 'DRAFT — Pending Owner Approval' }}
                </span>
            </div>

            <x-ui.table id="landing-rank-slabs" caption="Reference Rank Slabs (5% – 18% Differential Cap)">
                <thead>
                    <tr>
                        <th scope="col">Rank</th>
                        <th scope="col">Group Business Range</th>
                        <th scope="col">Rate</th>
                        <th scope="col">Self Business Target</th>
                        <th scope="col">Proposed Reward</th>
                        <th scope="col">Reward Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rankSlabs as $slab)
                        <tr>
                            <th scope="row">Rank {{ $slab->rank_level }} — {{ $slab->name }}</th>
                            <td data-label="Group Business Range">₹{{ number_format((float) $slab->group_business_min) }} – ₹{{ number_format((float) $slab->group_business_max) }}</td>
                            <td data-label="Rate"><span class="font-semibold text-[#1B4D3E]">{{ number_format((float) $slab->commission_rate, 0) }}%</span></td>
                            <td data-label="Self Business Target">₹{{ number_format((float) $slab->self_business_target) }}</td>
                            <td data-label="Proposed Reward">{{ $slab->reward_name }}</td>
                            <td data-label="Reward Value">₹{{ number_format((float) $slab->reward_value) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        </div>
    </section>

    {{-- SECTION 15: Dynamic Milestone Performance Rewards --}}
    <section id="rewards" class="bg-[#F7F5F1] py-20 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="max-w-2xl space-y-2">
                <p class="eyebrow">Milestone Recognition</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Proposed <strong class="font-semibold">performance rewards</strong>
                </h2>
                <p class="text-sm text-[#5F5A52]">Eligibility requires verified rank &amp; self-business targets, KYC verification, zero unresolved disputes, and Finance/Admin approval.</p>
            </div>

            <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($rankSlabs as $slab)
                    <div class="bg-white border border-black/10 p-5 space-y-1.5">
                        <div class="text-[11px] font-display font-semibold uppercase tracking-[0.14em] text-[#8C6A43]">Rank {{ $slab->rank_level }}</div>
                        <div class="font-display font-medium text-sm text-[#161616]">{{ $slab->reward_name }}</div>
                        <div class="text-xs font-semibold text-[#1B4D3E]">Est. ₹{{ number_format((float) $slab->reward_value) }}</div>
                        <div class="text-[11px] text-[#5F5A52]">{{ $slab->is_draft ? 'Draft Proposal' : 'Approved' }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 16: 6-Role Unified Platform Governance --}}
    <section class="bg-white py-20 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">Access Control</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Dedicated workspaces for <strong class="font-semibold">every role</strong>
                </h2>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @php
                    $rolesSummary = [
                        ['Super Admin', 'Unified access across Projects, Sales, Finance, Policy Versioning, Overrides & Audit Trail.'],
                        ['Project Manager', 'Projects, RERA status, plot inventory, price history, holds and availability validation.'],
                        ['Sales Admin', 'Leads, duplicate resolution, site visits, booking approvals and sale verification.'],
                        ['Finance Admin', 'Cleared brokerage receipts, commission review, TDS setup, payout batches & reversals.'],
                        ['Associate / Leader', 'Personal sales, leads, site visits, genealogy tree, rank progression & income statements.'],
                        ['Auditor (Read-Only)', 'Read-only access to approved reports, payout summaries and activity records.'],
                    ];
                @endphp
                @foreach ($rolesSummary as [$rTitle, $rDesc])
                    <div class="border border-black/10 bg-[#FAF9F6] p-7 space-y-2">
                        <h3 class="font-display font-medium text-lg text-[#161616]">{{ $rTitle }}</h3>
                        <p class="text-sm text-[#5F5A52] leading-relaxed">{{ $rDesc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 17: Dynamic Client & Partner Testimonials --}}
    <section id="testimonials" class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="max-w-xl space-y-2">
                <p class="eyebrow">Client Reviews</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Trusted by <strong class="font-semibold">families &amp; partners</strong>
                </h2>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($testimonials as $review)
                    <blockquote class="bg-white border border-black/10 p-8 space-y-5 flex flex-col justify-between">
                        <div class="space-y-4">
                            <div class="text-[#B8936A] text-sm tracking-widest" aria-label="{{ $review->rating ?? 5 }} out of 5 stars">
                                {{ str_repeat('★', (int) ($review->rating ?? 5)) }}
                            </div>
                            <p class="text-sm text-[#1F1E1C] leading-relaxed">"{{ $review->body }}"</p>
                        </div>
                        <footer class="pt-4 border-t border-black/10 text-xs">
                            <div class="font-display font-semibold text-[#161616]">{{ $review->title }}</div>
                            @if ($review->subtitle)
                                <div class="text-[#5F5A52] mt-0.5">{{ $review->subtitle }}</div>
                            @endif
                        </footer>
                    </blockquote>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 18: Mid-Page Editorial Dual-Action CTA Banner --}}
    <section class="bg-white py-16 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <div class="bg-[#161616] text-white p-6 sm:p-10 lg:p-14 flex flex-wrap items-center justify-between gap-8">
                <div class="max-w-2xl space-y-2">
                    <p class="text-[11px] font-display font-semibold uppercase tracking-[0.18em] text-[#B8936A]">Personal Guidance</p>
                    <h2 class="font-display font-light text-2xl sm:text-4xl text-white">
                        Ready to walk the site or <strong class="font-semibold">join our advisory team?</strong>
                    </h2>
                    <p class="text-sm text-stone-300">Book a guided plot tour or register with an active Sponsor Code in minutes.</p>
                </div>
                <div class="flex flex-wrap gap-3">
                    <a href="#callback-inquiry" class="rounded-sm bg-[#B8936A] px-7 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-[#161616] hover:bg-[#cfa97e] transition">
                        Book Site Visit
                    </a>
                    <a href="{{ route('register') }}" class="rounded-sm border border-white/30 px-7 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-white hover:bg-white/10 transition">
                        Associate Register
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 19: RERA & Legal Compliance Guardrails --}}
    <section class="bg-[#F7F5F1] py-16 border-b border-black/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            <div class="space-y-2">
                <p class="eyebrow">Compliance &amp; Law</p>
                <h2 class="font-display font-light text-2xl sm:text-3xl text-[#161616]">
                    RERA, Direct-Selling &amp; <strong class="font-semibold">tax guardrails</strong>
                </h2>
            </div>
            <div class="grid gap-6 md:grid-cols-3 text-sm">
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">RERA Act, 2016 (Sec 9 &amp; 10)</h3>
                    <p class="text-xs text-[#5F5A52] leading-relaxed">Projects include configurable RERA registration number, status, and document registers checked prior to verified plot sales.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">Direct Selling Rules 2021 / 2023</h3>
                    <p class="text-xs text-[#5F5A52] leading-relaxed">Strict prohibition of pyramid schemes, guaranteed returns, or recruitment bonuses. Sales-only brokerage model.</p>
                </div>
                <div class="bg-white border border-black/10 p-7 space-y-2">
                    <h3 class="font-display font-medium text-base text-[#161616]">CA-Configured Deductions</h3>
                    <p class="text-xs text-[#5F5A52] leading-relaxed">Statutory TDS rates are configured by Finance after CA review; optional processing charges remain disabled by default.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 20: Dynamic Accessible FAQ Accordion --}}
    <section id="faq" class="bg-white py-20 sm:py-24 border-b border-black/10" aria-labelledby="faq-heading">
        <div class="max-w-4xl mx-auto px-4 sm:px-8 space-y-10">
            <div class="space-y-2">
                <p class="eyebrow">Clarity First</p>
                <h2 id="faq-heading" class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Frequently asked <strong class="font-semibold">questions</strong>
                </h2>
            </div>

            <div class="faq-accordion">
                @foreach ($faqs as $faq)
                    <details>
                        <summary>{{ $faq->title }}</summary>
                        <p class="mt-3 text-sm text-[#5F5A52] leading-relaxed">{{ $faq->body }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 21: Dynamic Callback Inquiry Form --}}
    <section id="callback-inquiry" class="bg-[#F7F5F1] py-20 sm:py-24 border-b border-black/10">
        <div class="max-w-5xl mx-auto px-4 sm:px-8 grid gap-12 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 space-y-5">
                <p class="eyebrow">Request A Callback</p>
                <h2 class="font-display font-light text-3xl sm:text-4xl text-[#161616]">
                    Speak with an <strong class="font-semibold">adviser</strong>
                </h2>
                <p class="text-sm text-[#5F5A52] leading-relaxed">
                    Share your preferred corridor and mobile number. Dropdown options are managed live by Super Admin and routed straight to our inquiry inbox.
                </p>
                <div class="bg-white border border-black/10 p-5 text-xs text-[#5F5A52] space-y-2">
                    <div><strong class="text-[#161616]">Confidential Handling:</strong> Contact numbers are normalized solely for inquiry follow-up and duplicate protection.</div>
                    <div><a href="{{ route('policy.privacy') }}" class="more-link">Read privacy policy →</a></div>
                </div>
            </div>

            <div class="lg:col-span-7 bg-white border border-black/10 p-5 sm:p-8 lg:p-10 shadow-xs">
                <form method="POST" action="{{ route('landing.inquiry') }}" data-validate novalidate>
                    @csrf

                    <x-ui.form-field
                        name="full_name"
                        label="Full Name"
                        type="text"
                        autocomplete="name"
                        required
                    />

                    <div class="grid sm:grid-cols-2 gap-x-4">
                        <x-ui.form-field
                            name="mobile"
                            label="Mobile Number"
                            type="text"
                            inputmode="numeric"
                            autocomplete="tel"
                            hint="10-digit Indian mobile number"
                            required
                        />

                        <div class="form-field">
                            <label for="field-preferred_area">Preferred Plot Area <span class="text-red-700" aria-hidden="true">*</span></label>
                            <select id="field-preferred_area" name="preferred_area" class="form-control" required>
                                @foreach ($plotCorridors as $corridor)
                                    <option value="{{ $corridor->name }}" @selected(old('preferred_area') === $corridor->name)>{{ $corridor->name }}</option>
                                @endforeach
                            </select>
                            @if ($errors->has('preferred_area'))
                                <span class="text-xs font-medium text-red-700" role="alert">{{ $errors->first('preferred_area') }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="grid sm:grid-cols-2 gap-x-4">
                        <div class="form-field">
                            <label for="field-plot_dimension">Plot Dimension</label>
                            <select id="field-plot_dimension" name="plot_dimension" class="form-control">
                                @foreach ($plotDimensionOptions as $opt)
                                    <option value="{{ $opt->value }}" @selected(old('plot_dimension') === $opt->value)>{{ $opt->label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-field">
                            <label for="field-inquiry_type">Inquiry Type <span class="text-red-700" aria-hidden="true">*</span></label>
                            <select id="field-inquiry_type" name="inquiry_type" class="form-control" required>
                                @foreach ($inquiryTypeOptions as $opt)
                                    <option value="{{ $opt->value }}" @selected(old('inquiry_type') === $opt->value)>{{ $opt->label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="mb-6 flex items-start gap-3">
                        <input id="privacy_accepted" name="privacy_accepted" type="checkbox" value="1" required class="mt-1 h-4 w-4 accent-[#161616] rounded border-stone-400">
                        <label for="privacy_accepted" class="text-xs text-[#5F5A52] leading-relaxed">
                            I agree to the <a href="{{ route('policy.privacy') }}" class="font-semibold text-[#161616] underline">Privacy Policy</a> and consent to receive a property callback.
                        </label>
                    </div>
                    @if ($errors->has('privacy_accepted'))
                        <p class="mb-4 text-xs font-medium text-red-700" role="alert">{{ $errors->first('privacy_accepted') }}</p>
                    @endif

                    <button type="submit" class="w-full rounded-sm bg-[#161616] px-6 py-4 text-xs font-display font-semibold uppercase tracking-[0.16em] text-white hover:bg-[#8C6A43] transition cursor-pointer">
                        Request Callback
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- SECTION 22: Pre-Footer Executive Strip --}}
    <section class="bg-white py-10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 flex flex-wrap items-center justify-between gap-4 text-sm">
            <div>
                <span class="font-display font-medium text-[#161616]">Already registered as Staff or Associate?</span>
                <span class="text-[#5F5A52] ml-1.5 text-xs">Sign in to access project inventory, leads, genealogy, or payout statements.</span>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="rounded-sm border border-black/25 px-5 py-2.5 text-xs font-display font-semibold uppercase tracking-[0.14em] text-[#161616] hover:bg-[#F7F5F1] transition">Staff &amp; Associate Login</a>
                <a href="{{ route('register') }}" class="rounded-sm bg-[#161616] px-5 py-2.5 text-xs font-display font-semibold uppercase tracking-[0.14em] text-white hover:bg-[#8C6A43] transition">Register with Sponsor Code</a>
            </div>
        </div>
    </section>

    {{-- Native Dialog Lightbox for Gallery --}}
    <dialog id="gallery-lightbox" class="ui-modal" aria-labelledby="gallery-lightbox-title" closedby="any">
        <div class="p-4 sm:p-6 space-y-3">
            <div class="flex items-center justify-between gap-4">
                <h1 id="gallery-lightbox-title" class="font-display text-sm font-semibold text-[#161616]">Project Gallery</h1>
                <form method="dialog">
                    <button type="submit" value="cancel" class="rounded-sm px-3.5 py-1.5 text-xs font-display font-semibold uppercase tracking-wider text-[#161616] bg-[#F7F5F1] hover:bg-[#EFEAE0] cursor-pointer">Close</button>
                </form>
            </div>
            <img id="gallery-lightbox-img" src="" alt="" class="w-full aspect-[16/10] object-cover">
        </div>
    </dialog>
@endsection
