@extends('layouts.app')

@section('title', ($settings?->company_name ?? 'RealEstate MLM') . ' — Plotted Townships & Associate Network')

@section('content')
    @php
        $plotAreas = [
            ['zone' => 'East Bypass Corridor', 'tag' => 'High Growth', 'sizes' => '1,000 – 1,800 sq.ft', 'desc' => 'Wide 40ft internal avenues, underground cabling, and direct arterial connectivity.'],
            ['zone' => 'Ring Road Sector', 'tag' => 'Residential Prime', 'sizes' => '1,200 – 2,400 sq.ft', 'desc' => 'Gated villa plots bordered by landscaped parks and community clubhouse access.'],
            ['zone' => 'Highway Commercial Belt', 'tag' => 'Mixed-Use', 'sizes' => '1,500 – 3,200 sq.ft', 'desc' => 'Corner & front-facing commercial plots ideal for showrooms and retail plazas.'],
            ['zone' => 'Airport Link Zone', 'tag' => 'Future Ready', 'sizes' => '1,000 – 2,000 sq.ft', 'desc' => 'Emerging residential enclave near transit hubs with verified title documentation.'],
            ['zone' => 'Green Valley Enclave', 'tag' => 'Eco Township', 'sizes' => '1,100 – 1,800 sq.ft', 'desc' => 'Tree-lined stone boulevards, rainwater harvesting, and serene family living.'],
            ['zone' => 'Metro Extension Phase', 'tag' => 'Investment Grade', 'sizes' => '1,250 – 2,200 sq.ft', 'desc' => 'Planned urban plots with clear demarcation and phased milestone payment plans.'],
        ];

        $featuredProjects = [
            [
                'code' => 'PRJ-01',
                'title' => 'Green Valley Enclave',
                'area' => 'East Bypass Corridor',
                'sizes' => '1,000 – 1,800 sq.ft',
                'facing' => 'East & North Corner Plots',
                'status' => 'AVAILABLE',
                'image' => asset('images/plot-green-valley.jpg'),
                'alt' => 'Wide concrete avenue and demarcated green residential plots at Green Valley Enclave',
            ],
            [
                'code' => 'PRJ-02',
                'title' => 'Emerald Heights Township',
                'area' => 'Ring Road Sector',
                'sizes' => '1,200 – 2,400 sq.ft',
                'facing' => 'Park-Facing Villa Plots',
                'status' => 'RERA CHECK PENDING',
                'image' => asset('images/plot-emerald-heights.jpg'),
                'alt' => 'Travertine stone clubhouse and landscaped garden overlooking residential plots',
            ],
            [
                'code' => 'PRJ-03',
                'title' => 'Royal Gateway Estates',
                'area' => 'Highway Commercial Belt',
                'sizes' => '1,500 – 3,000 sq.ft',
                'facing' => 'Main Boulevard Facing',
                'status' => 'AVAILABLE',
                'image' => asset('images/hero-township.jpg'),
                'alt' => 'Sunlit limestone entrance gateway and manicured avenue of Royal Gateway Estates',
            ],
        ];

        $galleryItems = [
            ['title' => 'Grand Limestone Entrance Gateway', 'subtitle' => 'Royal Gateway Estates • Morning Light', 'src' => asset('images/hero-township.jpg'), 'pos' => 'object-center'],
            ['title' => '40ft Paved Boulevard & Plot Curbing', 'subtitle' => 'Green Valley Enclave • Underground Utilities', 'src' => asset('images/plot-green-valley.jpg'), 'pos' => 'object-center'],
            ['title' => 'Clubhouse & Infinity Reflecting Pool', 'subtitle' => 'Emerald Heights • Resident Amenities', 'src' => asset('images/plot-emerald-heights.jpg'), 'pos' => 'object-center'],
            ['title' => 'Landscaped Central Greens & Avenue', 'subtitle' => 'East Bypass Corridor • Family Parks', 'src' => asset('images/hero-township.jpg'), 'pos' => 'object-left'],
            ['title' => 'Corner Villa Plot Demarcation', 'subtitle' => 'Ring Road Sector • Clear Stone Boundaries', 'src' => asset('images/plot-green-valley.jpg'), 'pos' => 'object-right'],
            ['title' => 'Golden-Hour Township Pavilion', 'subtitle' => 'Emerald Heights • Community Lounge', 'src' => asset('images/plot-emerald-heights.jpg'), 'pos' => 'object-right'],
        ];
    @endphp

    {{-- SECTION 1: Light Luxury Editorial Hero --}}
    <section class="bg-[#FAF9F6] border-b border-[#E5DEC9]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 py-12 sm:py-20 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 space-y-6">
                <div class="inline-flex flex-wrap items-center gap-2 rounded-full border border-[#D8CEB8] bg-[#F3EFE7] px-3.5 py-1.5 text-xs font-semibold text-emerald-950">
                    <span>Verified Plot Advisory</span>
                    <span aria-hidden="true">•</span>
                    <span>RERA-Ready Workflow</span>
                    <span aria-hidden="true">•</span>
                    <span>5%–18% Differential Plan</span>
                </div>

                <h1 class="text-3xl sm:text-5xl font-bold tracking-tight text-stone-900 leading-[1.12]">
                    Your Compass in Verified Plotted Real Estate &amp; Associate Partnerships
                </h1>

                <p class="text-base sm:text-lg text-stone-600 leading-relaxed">
                    Discover RERA-documented residential and commercial plot corridors with transparent legal checks, concurrency-locked allotment, and an auditable differential brokerage network built strictly on real plot sales.
                </p>

                <div class="flex flex-wrap items-center gap-3.5 pt-1">
                    <a href="#featured-projects" class="inline-flex items-center justify-center rounded-xl bg-emerald-900 px-6 py-3.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition">
                        Explore Plotted Projects
                    </a>
                    <a href="{{ route('register') }}" class="inline-flex items-center justify-center rounded-xl border border-stone-300 bg-white px-6 py-3.5 text-sm font-semibold text-stone-900 hover:bg-[#F3EFE7] transition">
                        Join as Associate
                    </a>
                    <a href="#callback-inquiry" class="inline-flex items-center justify-center px-3 py-3 text-sm font-semibold text-emerald-900 hover:underline underline-offset-4">
                        Book a Site Visit →
                    </a>
                </div>
            </div>

            <div class="lg:col-span-6 relative">
                <div class="overflow-hidden rounded-3xl border border-[#DFD7C5] bg-white shadow-xl">
                    <img
                        src="{{ asset('images/hero-township.jpg') }}"
                        alt="Sunlit limestone entrance gateway and tree-lined avenue of a plotted residential township"
                        fetchpriority="high"
                        width="1280"
                        height="720"
                        class="w-full aspect-[16/10] object-cover"
                    >
                </div>

                <div class="mt-4 sm:mt-0 sm:absolute sm:-bottom-5 sm:left-6 sm:right-6 rounded-2xl border border-[#E5DEC9] bg-white/95 backdrop-blur p-4 shadow-lg flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Zero-Recruitment-Income Policy</p>
                        <p class="text-xs sm:text-sm font-semibold text-stone-900">Commissions release only after verified sale &amp; cleared company brokerage</p>
                    </div>
                    <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-900">18% V1 Cap</span>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: Key Trust Metrics Bar --}}
    <section class="bg-white border-b border-[#E5DEC9] py-10 sm:pt-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-5">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-900">6 Corridors</div>
                <div class="mt-1 text-xs sm:text-sm font-medium text-stone-600">Curated residential &amp; commercial plot zones</div>
            </div>
            <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-5">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-900">12-Step</div>
                <div class="mt-1 text-xs sm:text-sm font-medium text-stone-600">Audited lead-to-registry sales lifecycle</div>
            </div>
            <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-5">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-900">₹0 Joining</div>
                <div class="mt-1 text-xs sm:text-sm font-medium text-stone-600">Strict real-sale-only brokerage payouts</div>
            </div>
            <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-5">
                <div class="text-2xl sm:text-3xl font-extrabold text-emerald-900">5% – 18%</div>
                <div class="mt-1 text-xs sm:text-sm font-medium text-stone-600">Transparent differential rank structure</div>
            </div>
        </div>
    </section>

    {{-- SECTION 3: Quick Plot Finder & Site-Visit Filter --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-10">
        <search>
            <form id="plot-finder-form" class="rounded-2xl border border-[#DFD7C5] bg-white p-5 sm:p-6 shadow-sm grid gap-4 md:grid-cols-4 items-end">
                <div>
                    <label for="finder-area" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Preferred Plot Area</label>
                    <select id="finder-area" name="finder_area" class="form-control">
                        @foreach ($plotAreas as $area)
                            <option value="{{ $area['zone'] }}">{{ $area['zone'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="finder-size" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Plot Dimension</label>
                    <select id="finder-size" name="finder_size" class="form-control">
                        <option value="1000-1400">1,000 – 1,400 sq.ft</option>
                        <option value="1400-2000">1,400 – 2,000 sq.ft</option>
                        <option value="2000+">2,000+ sq.ft (Villa / Corner)</option>
                    </select>
                </div>
                <div>
                    <label for="finder-purpose" class="block text-xs font-bold uppercase tracking-wider text-stone-600 mb-1.5">Purpose</label>
                    <select id="finder-purpose" name="finder_purpose" class="form-control">
                        <option value="home">Residential Self-Use</option>
                        <option value="commercial">Commercial Plot</option>
                        <option value="associate">Site Visit with Client</option>
                    </select>
                </div>
                <button type="submit" class="rounded-xl bg-emerald-900 px-5 py-3.5 text-sm font-bold text-white hover:bg-emerald-950 transition cursor-pointer min-h-[48px]">
                    Request Plot Availability
                </button>
            </form>
        </search>
    </section>

    {{-- SECTION 4: Prime Plot Areas & Growth Corridors --}}
    <section id="plot-areas" class="max-w-7xl mx-auto px-4 sm:px-6 py-14 space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Locations We Serve</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Prime Plot Areas &amp; Growth Corridors</h2>
                <p class="mt-1 text-sm text-stone-600 max-w-2xl">Explore planned plotted sectors selected for road width, clear title history, and long-term livability.</p>
            </div>
            <a href="#callback-inquiry" class="text-sm font-semibold text-emerald-900 hover:underline">Schedule Corridor Tour →</a>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($plotAreas as $area)
                <article class="rounded-2xl border border-[#E5DEC9] bg-white p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-4">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-full bg-[#F3EFE7] px-3 py-1 text-[11px] font-bold text-amber-900">{{ $area['tag'] }}</span>
                            <span class="text-xs font-semibold text-stone-500">{{ $area['sizes'] }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-stone-900">{{ $area['zone'] }}</h3>
                        <p class="text-sm text-stone-600 leading-relaxed">{{ $area['desc'] }}</p>
                    </div>
                    <a href="#callback-inquiry" class="text-xs font-bold text-emerald-900 hover:underline">Enquire Plots in {{ $area['zone'] }} →</a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- SECTION 5: Featured Plotted Developments --}}
    <section id="featured-projects" class="bg-white border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Featured Portfolio</span>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Featured Plotted Townships</h2>
                    <p class="mt-1 text-sm text-stone-600">Sample showcase layout — live Project Manager inventory activates in Phase 2.</p>
                </div>
                <span class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900">Sample Preview</span>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                @foreach ($featuredProjects as $project)
                    <article class="rounded-3xl border border-[#E5DEC9] bg-[#FAF9F6] overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col">
                        <img
                            src="{{ $project['image'] }}"
                            alt="{{ $project['alt'] }}"
                            loading="lazy"
                            width="800"
                            height="500"
                            class="w-full aspect-[16/10] object-cover"
                        >
                        <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-mono font-bold text-stone-500">{{ $project['code'] }}</span>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-semibold text-emerald-900">{{ $project['status'] }}</span>
                                </div>
                                <h3 class="text-xl font-bold text-stone-900">{{ $project['title'] }}</h3>
                                <p class="text-sm font-medium text-amber-900">{{ $project['area'] }}</p>
                                <p class="text-xs text-stone-600">{{ $project['sizes'] }} • {{ $project['facing'] }}</p>
                            </div>
                            <div class="pt-4 border-t border-[#E5DEC9] flex items-center justify-between text-xs">
                                <a href="#callback-inquiry" class="font-bold text-emerald-900 hover:underline">Book Site Visit</a>
                                <a href="{{ route('login') }}" class="font-semibold text-stone-700 hover:text-stone-900">Check Plot Lock →</a>
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 6: Private Off-Market & Corner Plot Desk --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
        <div class="rounded-3xl border border-[#DFD7C5] bg-[#F3EFE7] p-8 sm:p-12 grid gap-8 lg:grid-cols-12 items-center">
            <div class="lg:col-span-8 space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-900">Bespoke Advisory</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">Looking for Corner, Park-Facing, or Contiguous Family Plots?</h2>
                <p class="text-sm sm:text-base text-stone-700 leading-relaxed">
                    Not every plot preference fits a standard listing. Share your exact dimensions, facing preference, and timeline — our Sales Admin desk matches verified inventory with time-limited hold protection.
                </p>
            </div>
            <div class="lg:col-span-4 flex lg:justify-end">
                <a href="#callback-inquiry" class="inline-flex items-center justify-center rounded-xl bg-emerald-900 px-6 py-4 text-sm font-bold text-white shadow-sm hover:bg-emerald-950 transition">
                    Request Advisory Callback
                </a>
            </div>
        </div>
    </section>

    {{-- SECTION 7: Services for Buyers & Families --}}
    <section class="bg-white border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
            <div class="max-w-2xl">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">For Property Buyers</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">End-to-End Buyer Care &amp; Legal Clarity</h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-6 space-y-2">
                    <div class="text-xs font-bold text-emerald-900">01 • DUE DILIGENCE</div>
                    <h3 class="font-bold text-stone-900">RERA &amp; Title Checks</h3>
                    <p class="text-sm text-stone-600">Project document register, promoter agreements, and applicable RERA verification before registry.</p>
                </div>
                <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-6 space-y-2">
                    <div class="text-xs font-bold text-emerald-900">02 • SITE VISITS</div>
                    <h3 class="font-bold text-stone-900">Guided Site Inspection</h3>
                    <p class="text-sm text-stone-600">Scheduled on-site tours with boundary verification, road-width inspection, and visit notes.</p>
                </div>
                <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-6 space-y-2">
                    <div class="text-xs font-bold text-emerald-900">03 • FAIR ALLOTMENT</div>
                    <h3 class="font-bold text-stone-900">Zero Double-Booking</h3>
                    <p class="text-sm text-stone-600">Transaction-locked booking prevents two buyers from paying token amounts for the same plot.</p>
                </div>
                <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-6 space-y-2">
                    <div class="text-xs font-bold text-emerald-900">04 • RECEIPTS</div>
                    <h3 class="font-bold text-stone-900">Installment &amp; Registry</h3>
                    <p class="text-sm text-stone-600">Milestone installment tracking, bank reference receipts, and formal registry completion workflow.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 8: Services for Associate Partners --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <div class="max-w-2xl">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-800">For Sales Associates</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Built for Professional Real Estate Associates</h2>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#E5DEC9] bg-white p-6 space-y-2 shadow-sm">
                <h3 class="font-bold text-stone-900">Lead Ownership Protection</h3>
                <p class="text-sm text-stone-600">Normalized mobile/email duplicate checks protect your first-touch lead with Admin conflict resolution.</p>
            </div>
            <div class="rounded-2xl border border-[#E5DEC9] bg-white p-6 space-y-2 shadow-sm">
                <h3 class="font-bold text-stone-900">Sponsor Genealogy Tree</h3>
                <p class="text-sm text-stone-600">Track direct &amp; downline team counts, rank rates, Self Business, and Group Business clearly.</p>
            </div>
            <div class="rounded-2xl border border-[#E5DEC9] bg-white p-6 space-y-2 shadow-sm">
                <h3 class="font-bold text-stone-900">Direct + Team Income</h3>
                <p class="text-sm text-stone-600">Earn direct commission on personal verified sales plus differential overrides on downline sales.</p>
            </div>
            <div class="rounded-2xl border border-[#E5DEC9] bg-white p-6 space-y-2 shadow-sm">
                <h3 class="font-bold text-stone-900">Downloadable Statements</h3>
                <p class="text-sm text-stone-600">Line-by-line payout statements detailing Direct, Team, Back Forward, TDS, and Net Payable.</p>
            </div>
        </div>
    </section>

    {{-- SECTION 9: Upcoming Township Launches Spotlight --}}
    <section id="upcoming-launches" class="bg-white border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 overflow-hidden rounded-3xl border border-[#DFD7C5] shadow-md">
                <img
                    src="{{ asset('images/plot-emerald-heights.jpg') }}"
                    alt="Emerald Heights Township clubhouse and landscaped gardens"
                    loading="lazy"
                    width="1200"
                    height="750"
                    class="w-full aspect-[16/10] object-cover"
                >
            </div>
            <div class="lg:col-span-6 space-y-5">
                <span class="inline-flex rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-900">New Development Spotlight</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">Emerald Heights Phase II — Club &amp; Villa Plots</h2>
                <p class="text-sm sm:text-base text-stone-600 leading-relaxed">
                    Designed around a central travertine clubhouse, reflecting water courts, underground power lines, and 24×7 gated security. Pre-launch plot options are open for priority site-visit registration.
                </p>
                <ul class="grid sm:grid-cols-2 gap-2.5 text-sm text-stone-700">
                    <li>✓ 40ft &amp; 30ft Paved Internal Roads</li>
                    <li>✓ Gated Entry &amp; Perimeter Security</li>
                    <li>✓ Landscaped Parks &amp; Clubhouse</li>
                    <li>✓ Clear Demarcated Plot Stones</li>
                </ul>
                <div class="pt-2">
                    <a href="#callback-inquiry" class="inline-flex items-center justify-center rounded-xl bg-emerald-900 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-950 transition">
                        Register Priority Site Visit
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 10: Architectural & Site Photo Gallery (with Native Dialog Lightbox) --}}
    <section id="gallery" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Visual Tour</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Project &amp; Site Gallery</h2>
                <p class="mt-1 text-sm text-stone-600">Click any photograph to inspect full-size architectural details.</p>
            </div>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($galleryItems as $item)
                <figure class="group rounded-2xl border border-[#E5DEC9] bg-white overflow-hidden shadow-sm">
                    <button
                        type="button"
                        data-gallery-src="{{ $item['src'] }}"
                        data-gallery-title="{{ $item['title'] }} — {{ $item['subtitle'] }}"
                        class="block w-full text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-emerald-900"
                    >
                        <div class="overflow-hidden">
                            <img
                                src="{{ $item['src'] }}"
                                alt="{{ $item['title'] }}"
                                loading="lazy"
                                width="800"
                                height="520"
                                class="w-full aspect-[16/10] object-cover {{ $item['pos'] }} group-hover:scale-105 transition duration-500"
                            >
                        </div>
                        <figcaption class="p-4">
                            <div class="font-bold text-sm text-stone-900">{{ $item['title'] }}</div>
                            <div class="text-xs text-stone-500 mt-0.5">{{ $item['subtitle'] }}</div>
                        </figcaption>
                    </button>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- SECTION 11: Why Choose Our Platform (4 Pillars) --}}
    <section class="bg-[#F3EFE7] border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-900">Platform Integrity</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">Built on Financial &amp; Legal Discipline</h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-2xl bg-white border border-[#E5DEC9] p-6">
                    <h3 class="font-bold text-stone-900">No Recruitment Payouts</h3>
                    <p class="mt-2 text-sm text-stone-600">Zero income is created for adding members, generating codes, or joining fees.</p>
                </div>
                <div class="rounded-2xl bg-white border border-[#E5DEC9] p-6">
                    <h3 class="font-bold text-stone-900">Cleared Brokerage Only</h3>
                    <p class="mt-2 text-sm text-stone-600">Calculations use actual received brokerage excluding GST and external broker shares.</p>
                </div>
                <div class="rounded-2xl bg-white border border-[#E5DEC9] p-6">
                    <h3 class="font-bold text-stone-900">Immutable Snapshots</h3>
                    <p class="mt-2 text-sm text-stone-600">Rank rates are locked at eligibility time; cancellations post reversals without deletions.</p>
                </div>
                <div class="rounded-2xl bg-white border border-[#E5DEC9] p-6">
                    <h3 class="font-bold text-stone-900">Strict KYC Privacy</h3>
                    <p class="mt-2 text-sm text-stone-600">PAN, bank details, and buyer KYC are encrypted, masked, and audit-logged on access.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 12: 12-Step Verified Sale Workflow --}}
    <section id="sale-workflow" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-amber-800">End-to-End Traceability</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">12-Step Plot Sale &amp; Verification Lifecycle</h2>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 text-sm">
            @php
                $steps = [
                    ['01', 'Lead Created', 'Buyer details, project interest, consent & follow-up date logged.'],
                    ['02', 'Duplicate Check', 'Normalized mobile/email prevents conflicting associate claims.'],
                    ['03', 'Site Visit', 'Visit date, plot options, assigned associate & outcome recorded.'],
                    ['04', 'Plot Hold', 'Time-limited hold with automatic expiry release tracking.'],
                    ['05', 'Concurrency Booking', 'Transaction lock prevents simultaneous double-booking.'],
                    ['06', 'Payment Collection', 'Installment schedule, bank references & verified receipts.'],
                    ['07', 'Registry Verification', 'Project & buyer docs, agreement & RERA checks verified.'],
                    ['08', 'Brokerage Receipt', 'Finance confirms cleared net commissionable brokerage.'],
                    ['09', 'Sale Eligibility', 'Configured payment, registry & brokerage milestones met.'],
                    ['10', 'Differential Engine', 'Seller + actual upline chain computed up to 18% cap.'],
                    ['11', 'Finance Approval', 'Finance reviews ledger, deductions & approves batch.'],
                    ['12', 'Payout & Audit', 'Bank transfer reference recorded; reversals if cancelled.'],
                ];
            @endphp
            @foreach ($steps as [$num, $title, $desc])
                <div class="rounded-2xl border border-[#E5DEC9] bg-white p-5">
                    <div class="text-xs font-bold text-emerald-800">STEP {{ $num }}</div>
                    <h3 class="mt-1 font-bold text-stone-900">{{ $title }}</h3>
                    <p class="mt-1 text-xs text-stone-600 leading-relaxed">{{ $desc }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- SECTION 13: Worked Differential Commission Model --}}
    <section id="differential-model" class="bg-white border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-5 space-y-4">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Commission Math (Spec §6.3)</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">How Differential Payouts Prevent Over-Allocation</h2>
                <p class="text-sm text-stone-600 leading-relaxed">
                    Using an illustrative ₹20,00,000 plot sale with ₹40,000 cleared brokerage (2% sample): the direct seller receives their 5% rate, and each upline receives only the positive difference above what was already allocated below — stopping cleanly at the 18% cap.
                </p>
                <div class="rounded-2xl border border-[#E5DEC9] bg-[#FAF9F6] p-4 text-xs space-y-1 text-stone-700">
                    <div><strong>Total Chain Payout:</strong> ₹7,200 (18% of ₹40,000)</div>
                    <div><strong>Retained by Company:</strong> ₹32,800 (before operating costs)</div>
                    <div><strong>Unrelated Branches:</strong> ₹0</div>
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
                        <tr><th scope="row">Direct Seller</th><td data-label="Rank Rate">5%</td><td data-label="Allocated Below">0%</td><td data-label="Differential">5%</td><td data-label="Payout" class="font-bold text-emerald-900">₹2,000</td></tr>
                        <tr><th scope="row">Upline 1</th><td data-label="Rank Rate">13%</td><td data-label="Allocated Below">5%</td><td data-label="Differential">8%</td><td data-label="Payout" class="font-bold text-emerald-900">₹3,200</td></tr>
                        <tr><th scope="row">Upline 2</th><td data-label="Rank Rate">13%</td><td data-label="Allocated Below">13%</td><td data-label="Differential">0%</td><td data-label="Payout">₹0</td></tr>
                        <tr><th scope="row">Upline 3 – 7 (each)</th><td data-label="Rank Rate">14% → 18%</td><td data-label="Allocated Below">13% → 17%</td><td data-label="Differential">1% each</td><td data-label="Payout" class="font-bold text-emerald-900">₹400 × 5</td></tr>
                    </tbody>
                </x-ui.table>
            </div>
        </div>
    </section>

    {{-- SECTION 14: Draft Rank Slabs Matrix --}}
    <section id="slabs" class="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-6">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Reference Plan</span>
                <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Rank Slabs &amp; Business Volume Thresholds</h2>
                <p class="mt-1 text-sm text-stone-600">Seeded from specification as <strong>DRAFT</strong>. Rates above 18% remain disabled in V1.</p>
            </div>
            <span class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-900">DRAFT — Pending Owner Approval</span>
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
                        <td data-label="Rate"><span class="font-bold text-emerald-900">{{ number_format((float) $slab->commission_rate, 0) }}%</span></td>
                        <td data-label="Self Business Target">₹{{ number_format((float) $slab->self_business_target) }}</td>
                        <td data-label="Proposed Reward">{{ $slab->reward_name }}</td>
                        <td data-label="Reward Value">₹{{ number_format((float) $slab->reward_value) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </x-ui.table>
    </section>

    {{-- SECTION 15: Milestone Performance Rewards Showcase --}}
    <section id="rewards" class="bg-white border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Performance Milestones</span>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Proposed Rank Achievement Rewards</h2>
                    <p class="mt-1 text-sm text-stone-600">Rewards require verified rank &amp; self-business targets, KYC completion, zero open disputes, and Finance/Admin approval.</p>
                </div>
            </div>

            <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($rankSlabs as $slab)
                    <div class="rounded-2xl border border-[#EAE4D7] bg-[#FAF9F6] p-4 space-y-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-amber-900">Rank {{ $slab->rank_level }}</div>
                        <div class="font-bold text-stone-900 text-sm">{{ $slab->reward_name }}</div>
                        <div class="text-xs font-semibold text-emerald-900">Est. ₹{{ number_format((float) $slab->reward_value) }}</div>
                        <div class="text-[11px] text-stone-500">Draft Proposal</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- SECTION 16: 6-Role Unified Platform Governance --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <div>
            <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Role-Based Ecosystem</span>
            <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Dedicated Dashboards for Every Responsibility</h2>
        </div>

        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @php
                $rolesSummary = [
                    ['Super Admin', 'Unified access across Projects, Sales, Finance, Policy Versioning, Overrides & Audit Trail.'],
                    ['Project Manager', 'Projects, RERA status, plot inventory, price history, holds and availability validation.'],
                    ['Sales Admin', 'Leads, duplicate resolution, site visits, booking approvals and sale verification.'],
                    ['Finance Admin', 'Cleared brokerage receipts, commission review, TDS setup, payout batches & reversals.'],
                    ['Associate / Leader', 'Personal sales, leads, site visits, genealogy tree, rank progression & income statements.'],
                    ['Auditor (Read-Only)', 'Read-only access to approved reports, payout reconciliations and full audit logs.'],
                ];
            @endphp
            @foreach ($rolesSummary as [$rTitle, $rDesc])
                <div class="rounded-2xl border border-[#E5DEC9] bg-white p-6 shadow-sm">
                    <h3 class="font-bold text-stone-900">{{ $rTitle }}</h3>
                    <p class="mt-2 text-sm text-stone-600 leading-relaxed">{{ $rDesc }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- SECTION 17: Client & Associate Testimonials --}}
    <section id="testimonials" class="bg-[#F3EFE7] border-y border-[#E5DEC9] py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-900">Client &amp; Partner Voices</span>
                    <h2 class="mt-1 text-2xl sm:text-3xl font-bold text-stone-900">Trusted by Plot Buyers &amp; Sales Leaders</h2>
                </div>
            </div>

            <div class="grid gap-6 md:grid-cols-3">
                <blockquote class="rounded-2xl border border-[#DFD7C5] bg-white p-6 shadow-sm space-y-4">
                    <div class="text-amber-600 text-sm font-bold" aria-label="5 out of 5 stars">★★★★★</div>
                    <p class="text-sm text-stone-700 leading-relaxed">
                        "From our first site visit to registry verification, every installment receipt and plot boundary document was crystal clear. There was zero confusion on allotment."
                    </p>
                    <footer class="text-xs">
                        <div class="font-bold text-stone-900">Rajesh &amp; Sunita Verma</div>
                        <div class="text-stone-500">Plot Owners • East Bypass Corridor</div>
                    </footer>
                </blockquote>

                <blockquote class="rounded-2xl border border-[#DFD7C5] bg-white p-6 shadow-sm space-y-4">
                    <div class="text-amber-600 text-sm font-bold" aria-label="5 out of 5 stars">★★★★★</div>
                    <p class="text-sm text-stone-700 leading-relaxed">
                        "Having duplicate-lead protection and a transparent differential payout statement builds real trust in the field. Every rupee ties back to verified plot sales."
                    </p>
                    <footer class="text-xs">
                        <div class="font-bold text-stone-900">Ankit Sharma</div>
                        <div class="text-stone-500">Senior Associate • Team Leader</div>
                    </footer>
                </blockquote>

                <blockquote class="rounded-2xl border border-[#DFD7C5] bg-white p-6 shadow-sm space-y-4">
                    <div class="text-amber-600 text-sm font-bold" aria-label="5 out of 5 stars">★★★★★</div>
                    <p class="text-sm text-stone-700 leading-relaxed">
                        "As a finance reviewer, having cleared brokerage confirmation separated from booking tokens and full audit trails on reversals keeps compliance effortless."
                    </p>
                    <footer class="text-xs">
                        <div class="font-bold text-stone-900">CA Meera Kulkarni</div>
                        <div class="text-stone-500">Advisory &amp; Audit Consultant</div>
                    </footer>
                </blockquote>
            </div>
        </div>
    </section>

    {{-- SECTION 18: Mid-Page High-Impact Dual CTA Banner --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 py-14">
        <div class="rounded-3xl bg-emerald-950 text-white p-8 sm:p-12 flex flex-wrap items-center justify-between gap-6 shadow-xl">
            <div class="max-w-2xl space-y-2">
                <h2 class="text-2xl sm:text-3xl font-bold">Ready to Explore Verified Plots or Join Our Associate Team?</h2>
                <p class="text-sm sm:text-base text-emerald-100/90">Book an accompanied site tour or onboard with an active Sponsor Code in minutes.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="#callback-inquiry" class="rounded-xl bg-amber-300 px-6 py-3.5 text-sm font-bold text-stone-950 hover:bg-amber-200 transition">Book Site Visit</a>
                <a href="{{ route('register') }}" class="rounded-xl border border-white/25 bg-white/10 px-6 py-3.5 text-sm font-semibold text-white hover:bg-white/20 transition">Associate Register</a>
            </div>
        </div>
    </section>

    {{-- SECTION 19: RERA & Legal Compliance Guardrails --}}
    <section class="bg-white border-y border-[#E5DEC9] py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 space-y-6">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Regulatory Transparency</span>
                <h2 class="mt-1 text-2xl font-bold text-stone-900">RERA, Direct-Selling &amp; Tax Guardrails</h2>
            </div>
            <div class="grid gap-5 md:grid-cols-3 text-sm">
                <div class="rounded-2xl border border-[#E5DEC9] bg-[#FAF9F6] p-6 space-y-2">
                    <h3 class="font-bold text-stone-900">RERA Act, 2016 (Sec 9 &amp; 10)</h3>
                    <p class="text-xs text-stone-600 leading-relaxed">Projects include configurable RERA number, status, and document registers checked prior to verified plot sales.</p>
                </div>
                <div class="rounded-2xl border border-[#E5DEC9] bg-[#FAF9F6] p-6 space-y-2">
                    <h3 class="font-bold text-stone-900">Direct Selling Rules 2021 / 2023</h3>
                    <p class="text-xs text-stone-600 leading-relaxed">Strict prohibition of pyramid schemes, guaranteed returns, or recruitment bonuses. Sales-only compensation model.</p>
                </div>
                <div class="rounded-2xl border border-[#E5DEC9] bg-[#FAF9F6] p-6 space-y-2">
                    <h3 class="font-bold text-stone-900">CA-Configured Tax Deductions</h3>
                    <p class="text-xs text-stone-600 leading-relaxed">Statutory TDS rates are configurable by Finance after CA review; optional processing fees remain disabled by default.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 20: Accessible FAQ Accordion (modern-web-guidance: accordion) --}}
    <section id="faq" class="max-w-4xl mx-auto px-4 sm:px-6 py-16 space-y-6" aria-labelledby="faq-heading">
        <div class="text-center space-y-2">
            <span class="text-xs font-bold uppercase tracking-widest text-amber-800">Common Questions</span>
            <h2 id="faq-heading" class="text-2xl sm:text-3xl font-bold text-stone-900">Frequently Asked Questions</h2>
        </div>

        <div class="faq-accordion space-y-3">
            <details>
                <summary>Is any commission paid just for registering or recruiting Associates?</summary>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed">
                    No. Commission is earned strictly on verified, completed plot sales and cleared brokerage received by the company. Joining, ID creation, or downline headcount generates ₹0 payout.
                </p>
            </details>
            <details>
                <summary>How is double-booking of the same plot prevented?</summary>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed">
                    Plot holds and bookings execute inside database transactions with row-level locking (`lockForUpdate`) and unique availability constraints, making concurrent booking of the same plot impossible.
                </p>
            </details>
            <details>
                <summary>What is the maximum commission cap in V1?</summary>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed">
                    The V1 commission cap is strictly 18% of cleared commissionable brokerage across the seller and their actual upline chain. Rates above 18% are disabled without written owner policy sign-off.
                </p>
            </details>
            <details>
                <summary>What happens if a plot booking is cancelled or refunded?</summary>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed">
                    If cancelled before eligibility, zero commission is created. If cancelled or refunded after approval/payout, original financial rows are preserved and an auditable reversal entry adjusts commission and business totals.
                </p>
            </details>
            <details>
                <summary>Can another Associate view my PAN, bank account, or payout details?</summary>
                <p class="mt-3 text-sm text-stone-600 leading-relaxed">
                    No. KYC, PAN, and bank details are encrypted, masked by default, and restricted strictly by server-side RBAC policies with audit logging.
                </p>
            </details>
        </div>
    </section>

    {{-- SECTION 21: Guided Site Visit / Callback Inquiry Form --}}
    <section id="callback-inquiry" class="bg-[#F3EFE7] border-t border-[#E5DEC9] py-16">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 grid gap-10 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 space-y-4">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-900">Get In Touch</span>
                <h2 class="text-2xl sm:text-3xl font-bold text-stone-900">Request a Property Callback or Guided Site Visit</h2>
                <p class="text-sm text-stone-700 leading-relaxed">
                    Share your preferred corridor and contact number. Our advisory desk will reach out with verified plot dimensions, RERA status, and site-visit slots.
                </p>
                <div class="rounded-2xl border border-[#DFD7C5] bg-white p-5 text-xs text-stone-600 space-y-1.5">
                    <div><strong class="text-stone-900">Privacy Guaranteed:</strong> Mobile numbers are normalized solely for inquiry handling and duplicate protection.</div>
                    <div><a href="{{ route('policy.privacy') }}" class="font-semibold text-emerald-900 hover:underline">Read our full Privacy Policy →</a></div>
                </div>
            </div>

            <div class="lg:col-span-7 rounded-3xl border border-[#DFD7C5] bg-white p-7 sm:p-8 shadow-sm">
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
                                @foreach ($plotAreas as $area)
                                    <option value="{{ $area['zone'] }}" @selected(old('preferred_area') === $area['zone'])>{{ $area['zone'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="form-field">
                        <label for="field-inquiry_type">Inquiry Type <span class="text-red-700" aria-hidden="true">*</span></label>
                        <select id="field-inquiry_type" name="inquiry_type" class="form-control" required>
                            <option value="site_visit" @selected(old('inquiry_type') === 'site_visit')>Schedule Guided Site Visit</option>
                            <option value="plot_pricing" @selected(old('inquiry_type') === 'plot_pricing')>Plot Availability &amp; Pricing</option>
                            <option value="associate_onboarding" @selected(old('inquiry_type') === 'associate_onboarding')>Associate Network Onboarding</option>
                        </select>
                    </div>

                    <div class="mb-5 flex items-start gap-3">
                        <input id="privacy_accepted" name="privacy_accepted" type="checkbox" value="1" required class="mt-1 h-4 w-4 accent-emerald-800 rounded border-stone-400">
                        <label for="privacy_accepted" class="text-xs text-stone-700 leading-relaxed">
                            I agree to the <a href="{{ route('policy.privacy') }}" class="font-semibold text-emerald-900 underline">Privacy Policy</a> and consent to receive a property callback.
                        </label>
                    </div>
                    @if ($errors->has('privacy_accepted'))
                        <p class="mb-4 text-xs font-medium text-red-700" role="alert">{{ $errors->first('privacy_accepted') }}</p>
                    @endif

                    <button type="submit" class="w-full rounded-xl bg-emerald-900 px-6 py-3.5 text-sm font-bold text-white hover:bg-emerald-950 transition cursor-pointer">
                        Request Callback
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- SECTION 22: Pre-Footer Executive Strip --}}
    <section class="bg-white border-t border-[#E5DEC9] py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-wrap items-center justify-between gap-4 text-sm">
            <div>
                <span class="font-bold text-stone-900">Already registered as Staff or Associate?</span>
                <span class="text-stone-600 ml-1">Sign in to manage projects, leads, genealogy, or payouts.</span>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('login') }}" class="rounded-xl border border-stone-300 px-4 py-2 text-xs font-bold text-stone-900 hover:bg-[#FAF9F6]">Staff &amp; Associate Login</a>
                <a href="{{ route('register') }}" class="rounded-xl bg-emerald-900 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-950">Register with Sponsor Code</a>
            </div>
        </div>
    </section>

    {{-- Native Dialog Lightbox for Gallery --}}
    <dialog id="gallery-lightbox" class="ui-modal" aria-labelledby="gallery-lightbox-title" closedby="any">
        <div class="p-4 sm:p-5 space-y-3">
            <div class="flex items-center justify-between gap-4">
                <h1 id="gallery-lightbox-title" class="text-sm font-bold text-stone-900">Project Gallery</h1>
                <form method="dialog">
                    <button type="submit" value="cancel" class="rounded-lg px-3 py-1.5 text-xs font-semibold text-stone-700 bg-stone-100 hover:bg-stone-200 cursor-pointer">Close</button>
                </form>
            </div>
            <img id="gallery-lightbox-img" src="" alt="" class="w-full rounded-xl aspect-[16/10] object-cover">
        </div>
    </dialog>
@endsection
