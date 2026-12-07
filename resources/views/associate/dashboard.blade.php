@extends('layouts.app')

@section('title', 'Associate Portal — ' . config('app.name'))

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-10 space-y-8">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">
                    Associate Portal
                </span>
                <h1 class="mt-2 text-2xl font-bold text-slate-900">Welcome, {{ $user->name }}</h1>
                <p class="text-sm text-slate-600 mt-1">
                    Associate ID: <strong class="font-mono text-slate-900">{{ $associate?->associate_code }}</strong>
                    <span class="mx-2">•</span>
                    Referral Code: <strong class="font-mono text-emerald-800">{{ $associate?->referral_code }}</strong>
                </p>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-xs space-y-1">
                <div>Sponsor: <strong>{{ $associate?->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</strong></div>
                <div>KYC Status: <strong class="text-amber-800">{{ $associate?->kyc_status?->label() }}</strong></div>
            </div>
        </section>

        <section class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Self Business</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">₹0</div>
                <div class="mt-1 text-xs text-slate-500">Verified sales only (Phase 3)</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Group Business</div>
                <div class="mt-2 text-2xl font-extrabold text-slate-900">₹0</div>
                <div class="mt-1 text-xs text-slate-500">Downline verified sales (Phase 3)</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Direct Income</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-800">₹0</div>
                <div class="mt-1 text-xs text-slate-500">₹0 joining bonus policy active</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="text-xs font-semibold uppercase text-slate-500">Team Differential</div>
                <div class="mt-2 text-2xl font-extrabold text-emerald-800">₹0</div>
                <div class="mt-1 text-xs text-slate-500">Cleared brokerage payouts</div>
            </div>
        </section>
    </div>
@endsection
