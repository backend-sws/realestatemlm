@extends('layouts.app')

@section('title', 'Terms of Service — ' . config('app.name'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <header class="space-y-3 border-b border-stone-200 pb-6">
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-800">Platform Governance</span>
            <h1 class="text-3xl sm:text-4xl font-bold text-stone-900">Terms of Service &amp; Associate Policy</h1>
            <p class="text-sm text-stone-600">Effective Date: 04 December 2026 • Draft Policy Framework</p>
        </header>

        <div class="space-y-6 text-sm leading-relaxed text-stone-700">
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">1. Verified Plot Sales Only</h2>
                <p>All Associate commissions and team differentials accrue strictly from verified, completed plot sales and cleared brokerage actually received by the company. No payout is generated for registration, joining fees, sponsor creation, or recruitment.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">2. Sponsor Hierarchy Integrity</h2>
                <p>Each Associate has a single primary active sponsor. Self-sponsorship and circular team links are not permitted. Any sponsor change after a verified sale requires Super Admin approval and a documented reason.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">3. Commission Cap &amp; Policy Versioning</h2>
                <p>Differential payouts are capped at 18% of commissionable brokerage. Policy updates apply prospectively to future sales through effective-dated slabs.</p>
            </section>
        </div>
    </div>
@endsection
