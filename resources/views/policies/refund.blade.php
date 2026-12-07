@extends('layouts.app')

@section('title', 'Refund & Cancellation Policy — ' . config('app.name'))

@section('content')
    <div class="max-w-4xl mx-auto px-4 sm:px-6 py-16 space-y-8">
        <header class="space-y-3 border-b border-stone-200 pb-6">
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-800">Transaction Protection</span>
            <h1 class="text-3xl sm:text-4xl font-bold text-stone-900">Refund &amp; Cancellation Policy</h1>
            <p class="text-sm text-stone-600">Effective Date: 04 December 2026 • Auditable Ledger Reversals</p>
        </header>

        <div class="space-y-6 text-sm leading-relaxed text-stone-700">
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">1. Cancellation Before Commission Eligibility</h2>
                <p>If a plot hold expires or a booking is cancelled prior to commission eligibility, the plot returns to inventory validation and zero commission is created.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">2. Post-Approval Cancellation or Refund</h2>
                <p>If a sale is cancelled or refunded after commission calculation or payout, original financial records are never deleted. An auditable reversal/adjustment ledger entry is recorded and business volume totals are adjusted accordingly.</p>
            </section>
            <section class="space-y-2">
                <h2 class="text-lg font-bold text-stone-900">3. Partial Refunds</h2>
                <p>Partial refunds follow the owner-approved proportional reversal rule with documented reason, refund amount, and Finance/Admin approval.</p>
            </section>
        </div>
    </div>
@endsection
