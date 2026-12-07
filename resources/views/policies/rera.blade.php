@extends('layouts.app')

@section('title', 'RERA & Compliance Disclosure — ' . config('app.name'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <header class="space-y-3 border-b border-stone-200 pb-6">
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-800">Regulatory Guardrails</span>
            <h1 class="text-3xl sm:text-4xl font-bold text-stone-900">RERA &amp; Direct-Selling Compliance Disclosure</h1>
            <p class="text-sm text-stone-600">Informational Compliance Framework • Requires Legal &amp; CA Sign-Off Before Live Operations</p>
        </header>

        <div class="space-y-6 text-sm leading-relaxed text-stone-700">
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">1. Real Estate (Regulation and Development) Act, 2016</h2>
                <p>Sections 9 and 10 of RERA, 2016 govern registration and obligations of real estate agents facilitating sale or purchase in qualifying RERA-registered projects. Each project record in this system carries configurable RERA number, status, and document registers verified prior to live sale.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">2. Consumer Protection (Direct Selling) Rules, 2021 &amp; 2023 Amendment</h2>
                <p>The company prohibits pyramid or money-circulation schemes, guaranteed return claims, or income promises. All associate disclosures must use approved project brochures and verified contractual terms only.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">3. Statutory Tax Withholding</h2>
                <p>TDS and statutory deductions are never hardcoded and must be configured by Finance/Admin after Chartered Accountant review under prevailing Indian tax law.</p>
            </section>
        </div>
    </div>
@endsection
