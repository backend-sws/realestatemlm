@extends('layouts.app')

@section('title', $project->name . ' — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    <section class="page-breadcrumb-banner text-white py-10 sm:py-14">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a>
                <span class="mx-2">/</span>
                <a href="{{ route('public.projects') }}" class="hover:underline">Projects</a>
                <span class="mx-2">/</span>
                <span>{{ $project->name }}</span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h1 class="font-display font-bold text-2xl sm:text-4xl">{{ $project->name }}</h1>
                    <p class="text-sm text-emerald-50/90 mt-1">
                        {{ $project->project_code }} • {{ collect([$project->location, $project->city, $project->state])->filter()->implode(', ') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <span class="rounded-full bg-[#D95F02] px-4 py-1.5 text-xs font-bold text-white shadow-xs">
                        {{ $availableCount }} Plots Available
                    </span>
                    <a href="{{ route('public.contact', ['area' => $project->location]) }}" class="rounded-lg bg-white text-[#034F2F] hover:bg-emerald-50 px-5 py-2.5 text-xs font-display font-bold uppercase tracking-wider transition">
                        Book Site Visit
                    </a>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-10 sm:py-12 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            @php
                $coverPath = $project->cover_image_path ?? 'images/deoghar-plots-avenue.jpg';
            @endphp

            <div class="rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden shadow-sm">
                <div class="px-5 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-sm sm:text-base font-bold text-[#001935]">Project Overview &amp; Full View</h2>
                        <p class="text-xs text-slate-500">Full uncropped project image / site plan</p>
                    </div>
                    <a href="{{ asset($coverPath) }}" target="_blank" class="rounded-lg border border-[#034F2F]/30 bg-[#EAF7F0] px-3.5 py-1.5 text-xs font-bold text-[#034F2F] hover:bg-[#034F2F] hover:text-white transition">
                        Open Full Resolution Image ↗
                    </a>
                </div>
                <div class="p-3 sm:p-5 flex justify-center bg-slate-100/70">
                    <img
                        src="{{ asset($coverPath) }}"
                        alt="{{ $project->name }}"
                        class="w-full h-auto max-h-[82vh] object-contain rounded-xl bg-white shadow-2xs"
                    >
                </div>
            </div>

            @if ($project->layout_image_path && $project->layout_image_path !== $coverPath)
                <div class="rounded-2xl border border-slate-200 bg-slate-50 overflow-hidden shadow-sm">
                    <div class="px-5 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                        <h2 class="font-display text-sm sm:text-base font-bold text-[#001935]">Master Township Layout Map</h2>
                        <a href="{{ asset($project->layout_image_path) }}" target="_blank" class="rounded-lg border border-[#034F2F]/30 bg-[#EAF7F0] px-3.5 py-1.5 text-xs font-bold text-[#034F2F] hover:bg-[#034F2F] hover:text-white transition">
                            Open Full Map ↗
                        </a>
                    </div>
                    <div class="p-3 sm:p-5 flex justify-center bg-slate-100/70">
                        <img
                            src="{{ asset($project->layout_image_path) }}"
                            alt="{{ $project->name }} Layout Map"
                            class="w-full h-auto max-h-[82vh] object-contain rounded-xl bg-white shadow-2xs"
                        >
                    </div>
                </div>
            @endif

            <div class="grid gap-6 lg:grid-cols-3">
                <div class="lg:col-span-2 rounded-2xl border border-slate-200 bg-white p-6 space-y-3">
                    <h2 class="font-display text-lg font-bold text-[#001935]">About {{ $project->name }}</h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ $project->description ?: 'Clear-title plotted township with wide internal roads, demarcation, and convenient access to city corridors.' }}
                    </p>
                </div>
                <div class="rounded-2xl border border-emerald-200 bg-[#EAF7F0]/60 p-6 space-y-2.5 text-xs">
                    <h3 class="font-display text-sm font-bold text-[#034F2F] uppercase tracking-wider">Project Highlights</h3>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Project Code</span><strong class="font-mono text-slate-900">{{ $project->project_code }}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Location</span><strong class="text-slate-900 text-right">{{ $project->location }}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Total Units</span><strong class="text-slate-900">{{ $plots->count() }}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Available Plots</span><strong class="text-emerald-700">{{ $availableCount }}</strong></div>
                    <div class="flex justify-between gap-2"><span class="text-slate-600">Status</span><strong class="text-slate-900">{{ $project->status === 'ACTIVE' ? 'Approved Township' : 'Upcoming Phase' }}</strong></div>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-mint-band py-12 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <p class="eyebrow">Live Plot Inventory</p>
                    <h2 class="font-display font-bold text-2xl text-[#001935]">Plots in {{ $project->name }} ({{ $plots->count() }})</h2>
                </div>
                <a href="{{ route('public.projects') }}" class="text-xs font-bold text-[#034F2F] hover:underline">← Back to All Projects</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($plots as $plot)
                    @php
                        $isAvail = $plot->status === \App\Enums\PlotStatus::Available;
                    @endphp
                    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-col justify-between gap-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-display font-bold text-base text-[#001935]">Plot {{ $plot->plot_number }}</span>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $isAvail ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $plot->status->label() }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-1">
                                {{ $plot->block?->name ?? 'Main Block' }} • {{ number_format((float) $plot->area, 0) }} {{ $plot->unit }} • {{ $plot->facing ?: 'Standard' }} Facing
                            </p>
                            <p class="mt-2 text-lg font-bold text-[#034F2F]">₹{{ number_format($plot->netPrice(), 0) }}</p>
                        </div>
                        @if ($isAvail)
                            <a href="{{ route('public.contact', ['area' => $project->location, 'plot' => $plot->plot_number, 'size' => (int) $plot->area . ' ' . $plot->unit]) }}" class="rounded-lg bg-[#D95F02] hover:bg-[#C25500] text-white text-center py-2 text-xs font-bold transition">
                                Inquire / Book Visit
                            </a>
                        @endif
                    </article>
                @empty
                    <div class="sm:col-span-2 lg:col-span-3 rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">
                        No plots added to this project yet.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
@endsection
