@extends('layouts.app')

@section('title', 'Contact & Site Visit — ' . ($siteBrand['name'] ?? config('app.name')))

@section('content')
    @php
        $contactSection = $contents->get('contact_page');
    @endphp
    <section class="page-breadcrumb-banner text-white py-12 sm:py-16">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 space-y-2">
            <div class="text-xs font-semibold uppercase tracking-widest text-[#FDE68A]">
                <a href="{{ route('landing') }}" class="hover:underline">Home</a> <span class="mx-2">/</span> {{ $contactSection?->eyebrow ?? 'Contact Us' }}
            </div>
            <h1 class="font-display font-bold text-3xl sm:text-4xl">{{ $contactSection?->title ?? 'Contact Us & Book a Site Visit' }}</h1>
            <p class="text-sm text-emerald-50/90 max-w-2xl">
                {{ $contactSection?->subtitle ?? 'Speak directly with our advisory desk for plot availability, site tours, payment schedules, or legal paperwork review.' }}
            </p>
        </div>
    </section>

    <section id="callback-inquiry" class="bg-mint-band py-14 sm:py-16 border-b border-[#001935]/10">
        <div class="max-w-[84rem] mx-auto px-4 sm:px-8 grid gap-10 lg:grid-cols-12 items-start">
            <div class="lg:col-span-5 space-y-5">
                <div class="rounded-2xl bg-[#034F2F] text-white p-6 sm:p-8 shadow-md space-y-5">
                    <div>
                        <span class="inline-flex rounded-full bg-[#EC7308] px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-white">
                            Office &amp; Helpline
                        </span>
                        <h2 class="mt-3 font-display font-bold text-2xl">{{ $siteBrand['name'] ?? config('app.name') }}</h2>
                        <p class="text-xs text-emerald-100 mt-1">{{ $siteBrand['tagline'] ?? 'Plots & Residential Townships' }}</p>
                    </div>

                    <div class="space-y-3 text-xs text-emerald-50 border-t border-white/15 pt-4">
                        @if (! empty($siteBrand['phone']))
                            <div>
                                <div class="text-[11px] uppercase tracking-wider text-[#6EE7B7] font-bold">Phone Helpline</div>
                                <a href="tel:{{ preg_replace('/\s+/', '', $siteBrand['phone']) }}" class="text-sm font-bold text-white hover:text-[#FDE68A]">{{ $siteBrand['phone'] }}</a>
                            </div>
                        @endif
                        @if (! empty($siteBrand['email']))
                            <div>
                                <div class="text-[11px] uppercase tracking-wider text-[#6EE7B7] font-bold">Email Support</div>
                                <a href="mailto:{{ $siteBrand['email'] }}" class="text-sm font-semibold text-white hover:text-[#FDE68A]">{{ $siteBrand['email'] }}</a>
                            </div>
                        @endif
                        @if (! empty($siteBrand['address']))
                            <div>
                                <div class="text-[11px] uppercase tracking-wider text-[#6EE7B7] font-bold">Office Address</div>
                                <div class="text-xs leading-relaxed text-white">{{ $siteBrand['address'] }}</div>
                            </div>
                        @endif
                        <div>
                            <div class="text-[11px] uppercase tracking-wider text-[#6EE7B7] font-bold">Site Visit Hours</div>
                            <div class="text-xs text-white">{{ $siteBrand['hours'] ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST' }}</div>
                        </div>
                    </div>
                </div>

                <div class="rounded-2xl bg-white border border-[#001935]/12 p-5 space-y-2 text-xs text-[#52606D]">
                    <div class="font-display font-bold text-sm text-[#001935]">Already Bought a Plot With Us?</div>
                    <p>Sign in to your Customer Portal to view your booking status, installment receipts, and printable plot invoice.</p>
                    <a href="{{ route('login') }}" class="inline-flex rounded-lg bg-[#034F2F] px-4 py-2 font-bold text-white hover:bg-[#007A52] transition">
                        Open Buyer / Member Login →
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7">
                @include('public.partials.callback-form', [
                    'sourcePage' => 'contact',
                    'plotCorridors' => $plotCorridors,
                    'plotDimensionOptions' => $plotDimensionOptions,
                    'inquiryTypeOptions' => $inquiryTypeOptions,
                    'prefilledArea' => $prefilledArea ?? '',
                    'prefilledSize' => $prefilledSize ?? '',
                    'prefilledPlot' => $prefilledPlot ?? '',
                ])
            </div>
        </div>
    </section>
@endsection
