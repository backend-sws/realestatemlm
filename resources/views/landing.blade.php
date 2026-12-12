@extends('layouts.app')

@section('title', ($siteBrand['name'] ?? 'RealEstate Advisory') . ' — Residential, Villa & Farmhouse Plots')

@section('content')
    @php
        $hero = $contents->get('hero');
        $welcome = $contents->get('home_welcome');
        $advisory = $contents->get('advisory');
        $launch = $contents->get('launch_spotlight');
        $heroImage = $hero?->meta['image'] ?? ($hero?->meta['hero_image'] ?? 'images/hero-township.jpg');
        $welcomeImage = $welcome?->meta['image'] ?? 'images/plot-green-valley.jpg';
        $launchImage = $launch?->meta['image'] ?? 'images/plot-emerald-heights.jpg';
        $launchHighlights = $launch?->meta['highlights'] ?? [
            '40ft & 30ft Paved Boulevards',
            'Clubhouse & Landscaped Parks',
            'Underground Utilities & Drainage',
            'Stone-Demarcated Corner Plots',
        ];
    @endphp

    {{-- 1. Vibrant Colorful Indian Township Hero --}}
    <section class="relative overflow-hidden bg-gradient-to-br from-[#034F2F] via-[#045C37] to-[#001935] text-white">
        <div class="lg:absolute lg:inset-y-0 lg:right-0 lg:w-[56%]">
            <img
                src="{{ asset($heroImage) }}"
                alt="Sunlit entrance gateway and wide paved avenues of our plotted residential township"
                fetchpriority="high"
                width="1280"
                height="720"
                class="w-full h-64 sm:h-80 lg:h-full object-cover"
            >
            <div class="hidden lg:block absolute inset-0 bg-gradient-to-r from-[#034F2F] via-[#034F2F]/75 to-transparent"></div>
        </div>

        <div class="relative max-w-[84rem] mx-auto px-4 sm:px-8 py-12 sm:py-20 lg:py-24">
            <div class="max-w-xl space-y-6">
                <span class="inline-flex items-center gap-2 rounded-full bg-[#EC7308] px-3.5 py-1 text-[11px] font-display font-bold uppercase tracking-[0.14em] text-white shadow-xs">
                    {{ $hero?->eyebrow ?? 'Approved Plotted Townships • Clear Title Plots' }}
                </span>

                <h1 class="font-display font-bold text-3xl sm:text-5xl leading-[1.12] text-white">
                    {{ $hero?->title ?? 'Realise Your Dream of Owning a Verified Plot' }}
                </h1>

                <p class="text-sm sm:text-base text-emerald-50/95 leading-relaxed max-w-lg">
                    {{ $hero?->body ?? 'Discover well-planned residential, villa, and farmhouse plots with wide paved roads, gated security, green parks, and transparent documentation.' }}
                </p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <a href="{{ $hero?->cta_url ?? route('public.projects') }}" class="inline-flex items-center justify-center rounded-lg bg-[#D95F02] hover:bg-[#FF8700] px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.12em] text-white shadow-md transition">
                        {{ $hero?->cta_label ?? 'Explore Plots & Projects' }} →
                    </a>
                    <a href="{{ route('public.contact') }}" class="inline-flex items-center justify-center rounded-lg bg-white px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.12em] text-[#001935] hover:bg-[#EAF7F0] transition">
                        Book Free Site Visit
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Quick Plot Finder Strip (Routes to /projects) --}}
    <section class="bg-white border-b border-[#001935]/10 py-8">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <search>
                <form method="GET" action="{{ route('public.projects') }}#available-plots-list" class="rounded-2xl border border-[#001935]/15 bg-[#EAF7F0]/60 p-4 sm:p-6 grid gap-4 md:grid-cols-5 items-end shadow-2xs">
                    <div>
                        <label for="home-finder-project" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Project / Township</label>
                        <select id="home-finder-project" name="project_id" class="form-control">
                            <option value="">All Projects</option>
                            @foreach ($allProjects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }} ({{ $proj->available_plots_count }} open)</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="home-finder-area" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Plot No / Location</label>
                        <input id="home-finder-area" type="search" name="search" placeholder="e.g. A-1, Patna..." class="form-control">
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
                    <div>
                        <label for="home-finder-facing" class="block text-[11px] font-display font-bold uppercase tracking-wider text-[#034F2F] mb-1.5">Plot Facing</label>
                        <select id="home-finder-facing" name="facing" class="form-control">
                            <option value="">Any Facing</option>
                            <option value="East">East Facing</option>
                            <option value="North">North Facing</option>
                            <option value="West">West Facing</option>
                            <option value="South">South Facing</option>
                            <option value="North-East">North-East</option>
                            <option value="North-West">North-West</option>
                            <option value="South-East">South-East</option>
                            <option value="South-West">South-West</option>
                        </select>
                    </div>
                    <button type="submit" class="rounded-lg bg-[#034F2F] hover:bg-[#007A52] px-6 py-3.5 text-xs font-display font-bold uppercase tracking-[0.14em] text-white transition cursor-pointer min-h-[48px]">
                        Search Available Plots
                    </button>
                </form>
            </search>
        </div>
    </section>

    {{-- 3. Welcome / About Section (Mint-Green Indian Style Band) --}}
    <section class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6">
                <div class="rounded-2xl overflow-hidden border-4 border-white shadow-lg">
                    <img
                        src="{{ asset($welcomeImage) }}"
                        alt="{{ $welcome?->title ?? 'Planned residential plots with wide paved roads and green belt' }}"
                        loading="lazy"
                        width="1000"
                        height="650"
                        class="w-full aspect-[16/10] object-cover"
                    >
                </div>
            </div>

            <div class="lg:col-span-6 space-y-5">
                <p class="eyebrow">{{ $welcome?->eyebrow ?? 'Welcome To Our Plotted World' }}</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935] leading-tight">
                    Welcome To <span class="text-[#009966]">{{ $siteBrand['name'] ?? config('app.name', 'RealEstate Advisory') }}</span>
                </h2>
                @if ($welcome?->title)
                    <div class="text-sm font-semibold text-[#C25500]">{{ $welcome->title }}</div>
                @endif
                <p class="text-sm sm:text-base text-[#2D3748] leading-relaxed">
                    {{ $welcome?->body ?? 'We develop clear-title residential plots, gated villa townships, and managed farmhouse layouts designed for Indian families and long-term investors. Every project is planned with wide internal roads, proper drainage, boundary demarcation, and clean registry paperwork.' }}
                </p>
                <p class="text-sm text-[#52606D] leading-relaxed">
                    {{ $advisory?->body ?? 'From your first guided site visit to final registry handover, our dedicated team ensures transparent pricing, verified allotment, and digital payment receipts.' }}
                </p>
                <div class="pt-2 flex flex-wrap gap-3">
                    <a href="{{ $welcome?->cta_url ?? route('public.about') }}" class="inline-flex items-center rounded-lg border-2 border-[#001935] px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#001935] hover:text-white transition">
                        {{ $welcome?->cta_label ?? 'Read More About Us' }} →
                    </a>
                    <a href="{{ route('public.projects') }}" class="inline-flex items-center rounded-lg bg-[#D95F02] px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#C25500] transition">
                        Browse Plots
                    </a>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Saffron Split Showcase Card (Inspired by RSC Bhumi Split Promo) --}}
    <section class="bg-white py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <div class="grid lg:grid-cols-12 rounded-2xl overflow-hidden shadow-lg border border-[#001935]/10">
                <div class="lg:col-span-6 relative bg-slate-100 min-h-[260px] sm:min-h-[320px] lg:min-h-full">
                    <img
                        src="{{ asset($launchImage) }}"
                        alt="{{ $launch?->title ?? 'Featured Plotted Township' }}"
                        loading="lazy"
                        style="width: 100%; height: 100%; object-fit: cover;"
                        class="w-full h-64 sm:h-80 lg:absolute lg:inset-0 lg:h-full object-cover block"
                    >
                </div>

                <div class="lg:col-span-6 saffron-cta-band text-white p-6 sm:p-10 lg:p-12 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <span class="inline-flex rounded-full bg-white/20 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                            {{ $launch?->eyebrow ?? 'Featured Township Launch' }}
                        </span>
                        <h2 class="font-display font-bold text-2xl sm:text-3xl leading-snug">
                            {{ $launch?->title ?? 'Emerald Heights Phase II' }}
                        </h2>
                        <p class="text-sm text-orange-50 leading-relaxed italic">
                            {{ $launch?->body ?? 'Gated plotted township featuring a grand entrance gate, landscaped green parks, underground utilities, meditation lawn, and 24×7 security.' }}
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
                            <div><strong>Site Visit Helpline:</strong> {{ $siteBrand['phone'] }}</div>
                        @endif
                        @if (! empty($siteBrand['address']))
                            <div><strong>Office Address:</strong> {{ $siteBrand['address'] }}</div>
                        @endif
                        <div class="flex flex-wrap gap-3 pt-2">
                            <a href="{{ route('public.contact') }}" class="rounded-lg bg-white px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#EAF7F0] transition">
                                Book A Site Visit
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

    {{-- 5. Amenities: Rejuvenating Life (4x2 Warm Peach-Gradient Grid) --}}
    <section class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <p class="eyebrow">Township Lifestyle</p>
                <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                    Amenities: <span class="text-[#009966]">Rejuvenating Life</span>
                </h2>
                <p class="text-sm text-[#52606D]">Designed for Indian families with wide roads, landscaped parks, daily security, and open community zones.</p>
            </div>

            @php
                $amenities = [
                    ['01', '40ft & 30ft Paved Roads', 'Wide black-top avenues with kerb stones and solar street lights.', 'bg-[#034F2F]'],
                    ['02', 'Kids Play Area', 'Safe dedicated children play park with swings and open green lawns.', 'bg-[#D95F02]'],
                    ['03', 'Meditation & Yoga Lawn', 'Peaceful morning walking tracks and shaded landscaped garden.', 'bg-[#009966]'],
                    ['04', 'Senior Citizen Sit-Out', 'Calm seating alcoves and green pathways for elders.', 'bg-[#001935]'],
                    ['05', 'Badminton & Sports Court', 'Outdoor activity courts for family recreation and fitness.', 'bg-[#D95F02]'],
                    ['06', 'Gated 24×7 Security', 'Grand entrance arch with perimeter wall and guarded entry.', 'bg-[#034F2F]'],
                    ['07', 'Water & Drainage System', 'Underground storm-water drains and reliable water line.', 'bg-[#009966]'],
                    ['08', 'Temple & Community Lawn', 'Dedicated serene space for cultural gatherings and festivals.', 'bg-[#001935]'],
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

    {{-- 6. Latest Projects & Live Plot Inventory Preview --}}
    <section id="featured-projects" class="bg-white py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Active Townships</p>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                        Latest <span class="text-[#009966]">Plotted Projects</span>
                    </h2>
                    <p class="text-sm text-[#52606D]">Clear-title residential, commercial, and farmhouse plot communities ready for site visit.</p>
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
                                    src="{{ asset($project->cover_image_path ?? 'images/plot-green-valley.jpg') }}"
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
                                        {{ $project->project_code }} • Clear Title Township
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
                                    src="{{ asset($project->image_path ?? 'images/plot-green-valley.jpg') }}"
                                    alt="{{ $project->title }}"
                                    loading="lazy"
                                    width="800"
                                    height="500"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-500"
                                >
                                <span class="absolute top-3 right-3 rounded-full bg-[#D95F02] px-3 py-1 text-[11px] font-bold text-white shadow-xs">
                                    Featured
                                </span>
                            </div>
                            <div class="p-6 flex-1 flex flex-col justify-between gap-4">
                                <div class="space-y-1.5">
                                    <div class="text-[11px] font-bold uppercase tracking-wider text-[#009966]">PRJ-0{{ $index + 1 }}</div>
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

    {{-- 7. Popular Plot Corridors + Ideal Buyer Services --}}
    <section id="plot-areas" class="bg-mint-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-12">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2 max-w-xl">
                    <p class="eyebrow">Growth Locations</p>
                    <h2 class="font-display font-bold text-3xl sm:text-4xl text-[#001935]">
                        Prime <span class="text-[#009966]">Plot Corridors</span>
                    </h2>
                    <p class="text-sm text-[#52606D]">Select any growing residential or commercial corridor to view available plot sizes.</p>
                </div>
                <a href="{{ route('public.projects') }}" class="more-link">See All Plots →</a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($plotCorridors as $index => $corridor)
                    <article class="rounded-2xl bg-white border border-[#001935]/12 p-6 shadow-2xs hover:shadow-md transition flex flex-col justify-between gap-5">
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

    {{-- 8. Green Stats Strip (Real Estate Trust Metrics Only) --}}
    <section class="bg-[#034F2F] text-white py-12">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid grid-cols-2 lg:grid-cols-4 gap-8 text-center">
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#6EE7B7]">{{ str_pad((string) $plotCorridors->count(), 2, '0', STR_PAD_LEFT) }}+</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Prime Plot Corridors</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#FDE68A]">{{ max($allProjects->count(), 3) }}+</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Planned Townships</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#6EE7B7]">100%</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Clear Legal Title &amp; Registry</div>
            </div>
            <div class="space-y-1">
                <div class="font-display font-bold text-3xl sm:text-4xl text-[#FDE68A]">24×7</div>
                <div class="text-xs sm:text-sm font-medium text-emerald-50">Customer Invoice Portal</div>
            </div>
        </div>
    </section>

    {{-- 9. Client Reviews (Soft Sky-Blue Gradient Band) --}}
    <section id="testimonials" class="testimonials-band py-16 sm:py-20 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <p class="eyebrow">Happy Plot Owners</p>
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

    {{-- 10. Quick Site Visit Callback Section + Saffron CTA Strip --}}
    <section id="callback-inquiry" class="bg-white py-16 sm:py-20">
        <div class="max-w-5xl mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 space-y-4">
                <p class="eyebrow">Book Your Visit</p>
                <h2 class="font-display font-bold text-3xl text-[#001935]">
                    Plan Your <span class="text-[#009966]">Site Visit Today</span>
                </h2>
                <p class="text-sm text-[#52606D] leading-relaxed">
                    Visit the project site with our property advisor, inspect plot boundaries and road width in person, and review complete layout &amp; registry paperwork.
                </p>
                <div class="rounded-xl bg-[#EAF7F0] border border-[#009966]/25 p-5 text-xs text-[#034F2F] space-y-2">
                    @if (! empty($siteBrand['phone']))
                        <div><strong>Helpline:</strong> {{ $siteBrand['phone'] }}</div>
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
                <h2 class="font-display font-bold text-xl sm:text-2xl">Looking For A Clear-Title Residential Or Farmhouse Plot?</h2>
                <p class="text-xs sm:text-sm text-orange-50 mt-1">Explore live plot layouts or schedule a guided family visit today.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.projects') }}" class="rounded-lg bg-white px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-[#001935] hover:bg-[#EAF7F0] transition">
                    Browse Plots
                </a>
                <a href="{{ route('public.contact') }}" class="rounded-lg bg-[#034F2F] px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-white hover:bg-[#023B23] transition">
                    Get Free Quote
                </a>
            </div>
        </div>
    </section>

    @include('public.partials.gallery-lightbox')
@endsection
