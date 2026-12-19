@extends('layouts.app')

@section('title', 'Plots & Projects — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    @php
        $projectsSection = $contents->get('projects_page');
    @endphp
    <section class="page-breadcrumb-banner text-white py-12 sm:py-16">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a> <span class="mx-2">/</span> {{ $projectsSection?->eyebrow ?? 'Plots & Projects' }}
            </div>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">{{ $projectsSection?->title ?? 'Available Plots & Townships' }}</h1>
            <p class="text-sm text-emerald-50/90 max-w-2xl">
                {{ $projectsSection?->subtitle ?? 'Browse active residential, commercial, and farmhouse plot townships with sizes, road widths, facings, and instant inquiry links.' }}
            </p>
        </div>
    </section>

    {{-- Filter Bar --}}
    <section class="bg-white border-b border-[#001935]/10 py-6">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8">
            <search>
                <form method="GET" action="{{ route('public.projects') }}" class="rounded-2xl border border-[#001935]/15 bg-[#EAF7F0]/60 p-4 sm:p-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 items-end">
                    <div>
                        <label for="pub-proj-search" class="block text-xs font-bold text-[#034F2F] mb-1">Search Plot / Corridor</label>
                        <input id="pub-proj-search" type="search" name="search" value="{{ $projectSearch ?? '' }}" placeholder="A-101, Bypass, Corridor..." class="form-control">
                    </div>

                    <div>
                        <label for="pub-proj-select" class="block text-xs font-bold text-[#034F2F] mb-1">Township / Project</label>
                        <select id="pub-proj-select" name="project_id" class="form-control">
                            <option value="">All Projects</option>
                            @foreach ($allProjects as $proj)
                                <option value="{{ $proj->id }}" @selected(($selectedProjectId ?? null) === $proj->id)>{{ $proj->name }} ({{ $proj->available_plots_count }} open)</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="pub-proj-size" class="block text-xs font-bold text-[#034F2F] mb-1">Plot Size</label>
                        <select id="pub-proj-size" name="size" class="form-control">
                            <option value="">Any Plot Size</option>
                            @foreach ($plotDimensionOptions as $opt)
                                <option value="{{ $opt->value }}" @selected(($selectedSize ?? '') === $opt->value)>{{ $opt->label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="pub-proj-facing" class="block text-xs font-bold text-[#034F2F] mb-1">Facing</label>
                        <select id="pub-proj-facing" name="facing" class="form-control">
                            <option value="">Any Facing</option>
                            @foreach (['East', 'North', 'West', 'South', 'North-East', 'North-West'] as $dir)
                                <option value="{{ $dir }}" @selected(($selectedFacing ?? '') === $dir)>{{ $dir }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="submit" class="rounded-lg bg-[#034F2F] hover:bg-[#007A52] px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-white transition cursor-pointer min-h-[48px] flex-1">
                            Filter Plots
                        </button>
                        <a href="{{ route('public.projects') }}" class="rounded-lg border border-[#001935]/20 bg-white px-4 py-3 text-xs font-bold text-[#001935] hover:bg-slate-50 transition min-h-[48px] inline-flex items-center">
                            Reset
                        </a>
                    </div>
                </form>
            </search>
        </div>
    </section>

    {{-- Section 1: Available Individual Plots (Directly below search bar) --}}
    <section id="available-plots-list" class="bg-white py-10 sm:py-12 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-6">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Live Plot Availability</p>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">
                        Available Plots <span class="text-[#009966]">({{ $availablePlots->total() }})</span>
                    </h2>
                </div>
                <a href="{{ route('public.contact') }}" class="rounded-lg bg-[#034F2F] px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider text-white">
                    Need Custom Size? Contact Us
                </a>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($availablePlots as $plot)
                    <article class="rounded-2xl border border-[#001935]/12 bg-[#FAFDFB] p-5 shadow-2xs hover:shadow-md transition flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-full bg-[#EAF7F0] border border-[#009966]/30 px-2.5 py-0.5 text-[11px] font-bold text-[#034F2F]">
                                    Available
                                </span>
                                @if ($plot->is_corner)
                                    <span class="rounded-full bg-[#FFF7ED] border border-[#EC7308]/40 px-2.5 py-0.5 text-[11px] font-bold text-[#C25500]">
                                        Corner Plot
                                    </span>
                                @endif
                            </div>

                            <div>
                                <div class="text-[11px] font-semibold uppercase tracking-wider text-[#009966]">
                                    {{ $plot->project?->name }} &middot; {{ $plot->project?->location }}
                                </div>
                                <h3 class="font-display font-bold text-lg text-[#001935] mt-0.5">
                                    Plot {{ $plot->plot_number }}
                                    @if ($plot->block_sector)
                                        <span class="text-xs font-medium text-[#52606D]">({{ $plot->block_sector }})</span>
                                    @endif
                                </h3>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 rounded-xl bg-white border border-slate-200/80 p-3 text-xs">
                                <div>
                                    <span class="text-[#52606D] block">Area</span>
                                    <strong class="text-[#001935]">{{ number_format((float) $plot->area, 2) }} {{ $plot->unit }}</strong>
                                </div>
                                <div>
                                    <span class="text-[#52606D] block">Plot Price</span>
                                    <strong class="text-[#034F2F]">₹{{ number_format($plot->netPrice(), 0) }}</strong>
                                </div>
                                <div>
                                    <span class="text-[#52606D] block">Facing</span>
                                    <strong class="text-[#001935]">{{ $plot->facing ?: 'Standard' }}</strong>
                                </div>
                                <div>
                                    <span class="text-[#52606D] block">Size / Road</span>
                                    <strong class="text-[#001935]">
                                        @if ($plot->width_ft && $plot->length_ft)
                                            {{ $plot->width_ft }}×{{ $plot->length_ft }} ft
                                        @elseif ($plot->front_road_width_ft)
                                            {{ $plot->front_road_width_ft }} ft Road
                                        @else
                                            Standard Layout
                                        @endif
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <a href="{{ route('public.contact', ['area' => $plot->project?->location, 'plot' => ($plot->project?->name . ' - Plot ' . $plot->plot_number)]) }}" class="w-full rounded-lg bg-[#D95F02] hover:bg-[#C25500] px-4 py-2.5 text-center text-xs font-display font-bold uppercase tracking-wider text-white transition">
                            Book Site Visit for Plot {{ $plot->plot_number }}
                        </a>
                    </article>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center space-y-2">
                        <p class="text-sm font-bold text-[#001935]">No available plots matched those filters.</p>
                        <p class="text-xs text-[#52606D]">Reset filters or contact our advisory desk for upcoming phases and corner plots.</p>
                    </div>
                @endforelse
            </div>

            <div>
                {{ $availablePlots->links() }}
            </div>
        </div>
    </section>

    {{-- Section 2: Plotted Townships --}}
    <section class="bg-mint-band py-14 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Featured Developments</p>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">Our <span class="text-[#009966]">Township Projects</span></h2>
                </div>
            </div>

            @if ($allProjects->isNotEmpty())
                <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($allProjects as $project)
                        <article class="rounded-2xl overflow-hidden bg-white border border-[#001935]/12 shadow-sm flex flex-col justify-between">
                            <div>
                                <a href="{{ route('public.projects.show', $project) }}" class="block relative overflow-hidden group">
                                    <img src="{{ asset($project->cover_image_path ?? 'images/deoghar-plots-avenue.jpg') }}" alt="{{ $project->name }}" class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-300">
                                    <span class="absolute top-3 right-3 rounded-full bg-[#D95F02] px-3 py-1 text-[11px] font-bold text-white shadow-xs">
                                        {{ $project->available_plots_count }} Plots Available
                                    </span>
                                </a>
                                <div class="p-6 space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-bold uppercase tracking-wider text-[#009966]">
                                        <span>{{ $project->project_code }}</span>
                                        <span>{{ $project->status === 'ACTIVE' ? 'Approved Township' : 'Upcoming Phase' }}</span>
                                    </div>
                                    <h3 class="font-display font-bold text-lg text-[#001935]">
                                        <a href="{{ route('public.projects.show', $project) }}" class="hover:text-[#034F2F] transition">{{ $project->name }}</a>
                                    </h3>
                                    <p class="text-xs text-[#52606D]">{{ $project->location }}</p>
                                    @if ($project->description)
                                        <p class="text-xs text-[#52606D] leading-relaxed pt-1">{{ $project->description }}</p>
                                    @endif
                                </div>
                            </div>

                            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                                <a href="{{ route('public.projects', ['project_id' => $project->id]) }}#available-plots-list" class="text-xs font-bold text-[#034F2F] hover:text-[#D95F02]">
                                    View Plots ({{ $project->available_plots_count }}) →
                                </a>
                                <a href="{{ route('public.contact', ['area' => $project->location]) }}" class="rounded-lg bg-[#D95F02] px-3 py-1.5 text-[11px] font-bold text-white hover:bg-[#C25500] transition">
                                    Book Site Visit
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="grid gap-6 md:grid-cols-3">
                    @foreach ($featuredProjects as $index => $project)
                        <article class="rounded-2xl overflow-hidden bg-white border border-[#001935]/12 shadow-sm flex flex-col">
                            <img src="{{ asset($project->image_path ?? 'images/deoghar-plots-avenue.jpg') }}" alt="{{ $project->title }}" class="w-full aspect-[16/10] object-cover">
                            <div class="p-6 space-y-2 flex-1">
                                <div class="text-[11px] font-bold uppercase tracking-wider text-[#009966]">PRJ-0{{ $index + 1 }}</div>
                                <h3 class="font-display font-bold text-lg text-[#001935]">{{ $project->title }}</h3>
                                @if ($project->subtitle)
                                    <p class="text-xs text-[#52606D]">{{ $project->subtitle }}</p>
                                @endif
                                @if ($project->body)
                                    <p class="text-xs text-[#52606D]">{{ $project->body }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
