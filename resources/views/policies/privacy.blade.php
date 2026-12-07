@extends('layouts.app')

@section('title', 'Privacy Policy — ' . config('app.name'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <header class="space-y-3 border-b border-stone-200 pb-6">
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-800">Legal &amp; Data Protection</span>
            <h1 class="text-3xl sm:text-4xl font-bold text-stone-900">Privacy Policy</h1>
            <p class="text-sm text-stone-600">Effective Date: 04 December 2026 • Applicable to Buyers, Leads, and Registered Associates</p>
        </header>

        <div class="space-y-6 text-sm leading-relaxed text-stone-700">
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">1. Information We Collect</h2>
                <p>We collect contact information (name, normalized mobile number, email address, preferred plot area), customer consent records, site visit logs, booking documentation, and—for registered Associates—KYC, PAN, and bank details solely for verified transaction processing and statutory compliance.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">2. Restricted Access &amp; Masking</h2>
                <p>Customer identity documents, KYC records, PAN numbers, and bank account details are encrypted at rest and masked by default. Associates cannot access the private KYC, bank details, or personal payouts of any other Associate.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">3. Audit Logging &amp; Retention</h2>
                <p>Every view or modification of sensitive identity, financial, sponsor hierarchy, or commission ledger records is logged with actor identity, timestamp, IP address, and reason. Financial and tax records are retained in accordance with Indian statutory law.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">4. Grievance &amp; Contact</h2>
                <p>For data correction, consent withdrawal, or privacy inquiries, contact our Compliance &amp; Grievance Officer via the official office desk or support portal.</p>
            </section>
        </div>
    </div>
@endsection
