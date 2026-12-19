@extends('layouts.app')

@section('title', 'About Us — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    @php
        $aboutSection = $contents->get('about_page');
        $aboutImage = $aboutSection?->meta['image'] ?? 'images/hero-deoghar-township.jpg';
    @endphp
    <section class="page-breadcrumb-banner text-white py-12 sm:py-16">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a> <span class="mx-2">/</span> About Us
            </div>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">About {{ $siteBrand['name'] ?? config('app.name') }}</h1>
            <p class="text-sm text-emerald-50/90 max-w-2xl">
                {{ $aboutSection?->subtitle ?? 'Building trusted plotted communities across growing Indian corridors with clear titles, wide roads, and family-first amenities.' }}
            </p>
        </div>
    </section>

    <section class="bg-mint-band py-16 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6">
                <div class="rounded-2xl overflow-hidden border-4 border-white shadow-lg">
                    <img src="{{ asset($aboutImage) }}" alt="{{ $aboutSection?->title ?? 'Plotted township entrance gateway' }}" class="w-full aspect-[16/10] object-cover">
                </div>
            </div>
            <div class="lg:col-span-6 space-y-5">
                <p class="eyebrow">{{ $aboutSection?->eyebrow ?? 'Who We Are' }}</p>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">
                    {{ $aboutSection?->title ?? 'Planned Indian Townships Built on Legal Clarity' }}
                </h2>
                <p class="text-sm text-[#2D3748] leading-relaxed">
                    {{ $aboutSection?->body ?? 'Every family buying land deserves complete transparency — verified registry papers, actual boundary demarcation, wide internal roads, and reliable infrastructure before stepping onto the plot.' }}
                </p>
                <p class="text-sm text-[#52606D] leading-relaxed">
                    Whether you are buying a residential home plot, a commercial boulevard space, or a peaceful weekend farmhouse plot, our advisory desk walks with you from site visit to registry deed handover.
                </p>
                <div class="grid sm:grid-cols-2 gap-4 pt-2">
                    <div class="rounded-xl bg-white border border-[#001935]/10 p-4">
                        <div class="font-display font-bold text-sm text-[#034F2F]">Our Mission</div>
                        <p class="text-xs text-[#52606D] mt-1">{{ $aboutSection?->meta['mission'] ?? 'Deliver dispute-free residential and farmhouse plots with 100% digital receipt & registry transparency.' }}</p>
                    </div>
                    <div class="rounded-xl bg-white border border-[#001935]/10 p-4">
                        <div class="font-display font-bold text-sm text-[#C25500]">Our Promise</div>
                        <p class="text-xs text-[#52606D] mt-1">{{ $aboutSection?->meta['promise'] ?? 'Lock-safe plot allotment so the exact plot you choose stays protected solely for your family.' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="bg-white py-16 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-10">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <p class="eyebrow">Why Buyers Trust Us</p>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">Four Pillars of <span class="text-[#009966]">Buyer Confidence</span></h2>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
                <div class="amenity-card p-6 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#C25500]">01 / Legal Review</div>
                    <h3 class="font-display font-bold text-base text-[#001935]">Clear Legal Title</h3>
                    <p class="text-xs text-[#52606D] leading-relaxed">Every township includes verified land title documentation and project brochure review before plot booking.</p>
                </div>
                <div class="amenity-card p-6 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#034F2F]">02 / Guided Visits</div>
                    <h3 class="font-display font-bold text-base text-[#001935]">On-Site Inspection</h3>
                    <p class="text-xs text-[#52606D] leading-relaxed">Inspect plot measurements, facing, corner access, and 30ft–40ft roads in person with our team.</p>
                </div>
                <div class="amenity-card p-6 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#C25500]">03 / Digital Portal</div>
                    <h3 class="font-display font-bold text-base text-[#001935]">Buyer Receipt Portal</h3>
                    <p class="text-xs text-[#52606D] leading-relaxed">Download official invoices, installment slips, and registry deeds anytime from Customer Portal.</p>
                </div>
                <div class="amenity-card p-6 space-y-2">
                    <div class="text-xs font-bold uppercase tracking-wider text-[#034F2F]">04 / Handover</div>
                    <h3 class="font-display font-bold text-base text-[#001935]">Registry Support</h3>
                    <p class="text-xs text-[#52606D] leading-relaxed">Dedicated assistance through full payment milestones, boundary demarcation, and final registry.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="saffron-cta-band py-10 text-white">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-display font-bold text-xl sm:text-2xl">Ready To Explore Our Plotted Townships?</h2>
                <p class="text-xs sm:text-sm text-orange-50 mt-1">Browse available plots across active corridors or book a visit today.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('public.projects') }}" class="rounded-lg bg-white px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-[#001935]">View Projects</a>
                <a href="{{ route('public.contact') }}" class="rounded-lg bg-[#034F2F] px-5 py-3 text-xs font-display font-bold uppercase tracking-wider text-white">Contact Office</a>
            </div>
        </div>
    </section>
@endsection
