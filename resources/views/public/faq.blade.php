@extends('layouts.app')

@section('title', 'FAQ & Buyer Guide — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    @php
        $faqSection = $contents->get('faq_page');
    @endphp
    <section class="page-breadcrumb-banner text-white py-12 sm:py-16">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a> <span class="mx-2">/</span> {{ $faqSection?->eyebrow ?? 'FAQ & Buyer Guide' }}
            </div>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">{{ $faqSection?->title ?? 'Plot Buying Guide & FAQs' }}</h1>
            <p class="text-sm text-emerald-50/90 max-w-2xl">
                {{ $faqSection?->subtitle ?? 'Simple, step-by-step clarity on choosing a plot, reserving without double-booking risk, payment receipts, and final registry.' }}
            </p>
        </div>
    </section>

    {{-- Simple 4-Step Buyer Journey --}}
    <section class="bg-mint-band py-14 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-8">
            <div class="text-center max-w-xl mx-auto space-y-2">
                <p class="eyebrow">Simple Buying Process</p>
                <h2 class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">4 Easy Steps to <span class="text-[#009966]">Own Your Plot</span></h2>
            </div>

            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @php
                    $buyerSteps = [
                        ['01', 'Site Visit & Selection', 'Visit the township with our advisor, verify road width & facing, and shortlist your preferred plot number.'],
                        ['02', 'Lock-Safe Allotment', 'Your selected plot is blocked exclusively in your name so no other buyer can book the same plot.'],
                        ['03', 'Transparent Receipts', 'Pay booking & installment amounts via verified bank modes and download instant official invoices.'],
                        ['04', 'Registry & Possession', 'Complete final verification, collect your registered deed papers, and take clear physical possession.'],
                    ];
                @endphp
                @foreach ($buyerSteps as [$num, $title, $desc])
                    <div class="amenity-card p-6 space-y-2.5">
                        <span class="inline-flex rounded-full bg-[#034F2F] px-3 py-1 text-[11px] font-bold text-white">STEP {{ $num }}</span>
                        <h3 class="font-display font-bold text-base text-[#001935]">{{ $title }}</h3>
                        <p class="text-xs text-[#52606D] leading-relaxed">{{ $desc }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Dynamic FAQ Accordion --}}
    <section id="faq" class="bg-white py-14 sm:py-16 border-b border-[#001935]/10" aria-labelledby="faq-page-heading">
        <div class="max-w-4xl mx-auto px-4 sm:px-8 space-y-8">
            <div class="space-y-2">
                <p class="eyebrow">Common Questions</p>
                <h2 id="faq-page-heading" class="font-display font-bold text-2xl sm:text-3xl text-[#001935]">
                    Frequently Asked <span class="text-[#009966]">Questions</span>
                </h2>
            </div>

            <div class="faq-accordion">
                @foreach ($faqs as $faq)
                    <details>
                        <summary>{{ $faq->title }}</summary>
                        <p class="mt-3 text-sm text-[#52606D] leading-relaxed">{{ $faq->body }}</p>
                    </details>
                @endforeach
            </div>

            <div class="rounded-2xl bg-[#EAF7F0] border border-[#009966]/25 p-5 flex flex-wrap items-center justify-between gap-4 text-xs">
                <div class="space-y-1 text-[#034F2F]">
                    <div class="font-bold text-sm">Looking for buyer policy documents?</div>
                    <div>Review our Privacy Policy, Terms of Service, and Refund &amp; Cancellation Policy anytime.</div>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('policy.privacy') }}" class="rounded-lg bg-white border border-[#034F2F]/20 px-3.5 py-2 font-bold text-[#034F2F] hover:bg-slate-50">Privacy Policy</a>
                    <a href="{{ route('policy.refund') }}" class="rounded-lg bg-white border border-[#034F2F]/20 px-3.5 py-2 font-bold text-[#034F2F] hover:bg-slate-50">Refund Policy</a>
                </div>
            </div>
        </div>
    </section>
@endsection
