@extends('layouts.app')

@section('title', 'Gallery — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    @php
        $gallerySection = $contents->get('gallery_page');
    @endphp
    <section class="page-breadcrumb-banner text-white py-12 sm:py-16">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a> <span class="mx-2">/</span> {{ $gallerySection?->eyebrow ?? 'Gallery' }}
            </div>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">{{ $gallerySection?->title ?? 'Site & Project Photo Gallery' }}</h1>
            <p class="text-sm text-emerald-50/90 max-w-2xl">
                {{ $gallerySection?->subtitle ?? 'Take a visual tour of our entrance gates, 40ft & 30ft wide paved boulevards, landscaped parks, and township developments.' }}
            </p>
        </div>
    </section>

    <section id="gallery" class="bg-mint-band py-14 sm:py-16 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Site Photographs</p>
                    <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">
                        Township &amp; <span class="text-[#009966]">Development Highlights</span>
                    </h2>
                </div>
                <p class="text-xs text-[#52606D]">Tap or click any photograph to view full screen.</p>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($galleryItems as $item)
                    <figure class="group rounded-2xl border border-[#001935]/12 bg-white overflow-hidden shadow-2xs hover:shadow-md transition">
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
                                    height="520"
                                    class="w-full aspect-[16/10] object-cover group-hover:scale-[1.03] transition duration-500"
                                >
                            </div>
                            <figcaption class="p-5 border-t border-slate-100">
                                <div class="font-display font-bold text-sm text-[#001935]">{{ $item->title }}</div>
                                @if ($item->subtitle)
                                    <div class="text-xs text-[#009966] font-medium mt-1">{{ $item->subtitle }}</div>
                                @endif
                            </figcaption>
                        </button>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    <section class="saffron-cta-band py-10 text-white">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-xl sm:text-2xl">Want To Walk The Site In Person?</h2>
                <p class="text-xs sm:text-sm text-orange-50 mt-1">Our property advisors arrange daily site tours for families.</p>
            </div>
            <a href="{{ route('public.contact') }}" class="rounded-lg bg-white px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-[#001935]">
                Schedule Site Tour
            </a>
        </div>
    </section>

    @include('public.partials.gallery-lightbox')
@endsection
