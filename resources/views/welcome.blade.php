@extends('layouts.app')

@section('title', 'Real Estate Business System — Setup Overview')

@section('content')
    <div class="space-y-8">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <span class="inline-flex items-center rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">
                        Phase 0 Complete — Project & Architecture Setup
                    </span>
                    <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900">
                        Real Estate Business System & Associate Commission Plan
                    </h1>
                    <p class="mt-2 max-w-3xl text-sm text-slate-600">
                        Laravel 13 + MySQL + Blade + Tailwind CSS v4 foundation with Service-based architecture, domain Traits, Enums,
                        strict server-side FormRequest validation, and Laravel Boost MCP integration.
                    </p>
                </div>
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs text-amber-900">
                    <div class="font-bold uppercase tracking-wider">Live Payout Status</div>
                    <div class="mt-1 font-semibold">NEEDS_CONFIGURATION (Owner Policy Sign-Off Required)</div>
                </div>
            </div>
        </section>

        <section>
            <x-ui.table id="phase-roadmap" caption="Implementation Roadmap & Phase Status">
                <thead>
                    <tr>
                        <th scope="col">Phase</th>
                        <th scope="col">Scope</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">Phase 0 — Setup & Architecture</th>
                        <td data-label="Scope">Laravel 13, MySQL, Blade UI shell, Boost MCP, Service/Trait/Enum/Exception foundation, Docs</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-900">Completed</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 1 — Core Admin & Genealogy</th>
                        <td data-label="Scope">Auth, 6 RBAC roles, CompanySettings, RankSlabs (DRAFT), Associates, KYC, Sponsor Tree</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 2 — Projects, CRM & Booking</th>
                        <td data-label="Scope">Projects/RERA, Plot inventory + concurrency locks, Leads + duplicate checks, Site visits, Bookings, Brokerage receipts</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 3 — Rank & Commission Engine</th>
                        <td data-label="Scope">Self/Group Business ledger, Differential Commission Engine (18% cap), immutable snapshots, A01–A17 tests</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 4 — Finance, Payouts & Reports</th>
                        <td data-label="Scope">Payout batches, configurable deductions, reversals, CSV/PDF statements, Audit & Compliance reports</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 5 — Associate Portal & Rewards</th>
                        <td data-label="Scope">Mobile-responsive Associate dashboard, Team tree, Leads/Sales, Income statements, Reward claims</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                    <tr>
                        <th scope="row">Phase 6 — UAT, Security & Launch</th>
                        <td data-label="Scope">Security audit, RERA/legal & CA sign-off, owner policy lock, backup/restore verification</td>
                        <td data-label="Status"><span class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">Planned</span></td>
                    </tr>
                </tbody>
            </x-ui.table>
        </section>
    </div>
@endsection
