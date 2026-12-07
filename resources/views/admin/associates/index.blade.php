@extends('layouts.admin')

@section('title', 'Associates & KYC — ' . config('app.name'))
@section('page-title', 'Associate Network & KYC Directory')
@section('page-subtitle', 'Onboard associates under active sponsors and manage KYC/bank verification')

@section('content')
    <div class="space-y-8">
        {{-- Search & Filter --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <search>
                <form method="GET" action="{{ route('admin.associates.index') }}" class="grid gap-4 sm:grid-cols-3 items-end">
                    <div>
                        <label for="a-search" class="block text-xs font-semibold text-slate-700 mb-1">Search ID, Name, Mobile or Email</label>
                        <input id="a-search" name="search" type="search" value="{{ $search }}" placeholder="e.g. RE-1001 or SPON-ROOT" class="form-control">
                    </div>
                    <div>
                        <label for="a-kyc" class="block text-xs font-semibold text-slate-700 mb-1">KYC Status</label>
                        <select id="a-kyc" name="kyc_status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach ($kycStatuses as $kyc)
                                <option value="{{ $kyc->value }}" @selected($kycFilter === $kyc->value)>{{ $kyc->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer min-h-[48px]">Filter</button>
                        <a href="{{ route('admin.associates.index') }}" class="rounded-xl border border-slate-300 px-4 py-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 flex items-center">Reset</a>
                    </div>
                </form>
            </search>
        </section>

        {{-- Admin Onboard Associate Form --}}
        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900">Onboard New Associate (Zero Joining Bonus)</h2>
                <form method="POST" action="{{ route('admin.associates.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                        <input name="name" type="text" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                        <input name="mobile" type="text" inputmode="numeric" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                        <input name="email" type="email" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Sponsor Code *</label>
                        <input name="sponsor_code" type="text" required placeholder="SPON-ROOT" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Temp Password *</label>
                        <input name="password" type="password" required minlength="8" class="form-control">
                    </div>
                    <button type="submit" class="rounded-xl bg-emerald-900 px-4 py-3 text-xs font-bold text-white hover:bg-emerald-950 cursor-pointer min-h-[48px]">
                        + Create Associate
                    </button>
                </form>
            </section>
        @endif

        {{-- Directory Table --}}
        <section>
            <x-ui.table id="associates-directory-table" caption="Associates Directory ({{ $associates->total() }} total)">
                <thead>
                    <tr>
                        <th scope="col">Associate ID</th>
                        <th scope="col">Name</th>
                        <th scope="col">Referral Code</th>
                        <th scope="col">Sponsor</th>
                        <th scope="col">KYC</th>
                        <th scope="col">Status</th>
                        <th scope="col">Profile</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($associates as $associate)
                        <tr>
                            <th scope="row">{{ $associate->associate_code }}</th>
                            <td data-label="Name">{{ $associate->user?->name }}</td>
                            <td data-label="Referral Code"><span class="font-mono text-xs">{{ $associate->referral_code }}</span></td>
                            <td data-label="Sponsor">{{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</td>
                            <td data-label="KYC">{{ $associate->kyc_status->label() }}</td>
                            <td data-label="Status">{{ $associate->status }}</td>
                            <td data-label="Profile">
                                <a href="{{ route('admin.associates.show', $associate) }}" class="text-xs font-bold text-emerald-900 hover:underline">
                                    View / KYC →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-slate-500 py-6">No matching associates found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            <div class="mt-4">
                {{ $associates->links() }}
            </div>
        </section>
    </div>
@endsection
