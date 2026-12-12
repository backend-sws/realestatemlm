@extends('layouts.admin')

@section('title', 'Business Report — Associate Management')
@section('page-title', 'Associate Management — Business Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Criteria</h2>
            </div>
            <form method="GET" action="{{ route('admin.associates.business-report') }}" class="p-4 grid gap-3 sm:grid-cols-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Associate Code / Name</label>
                    <input type="search" name="search" value="{{ $search }}" placeholder="RE-1001..." class="form-control">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.associates.business-report') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">Associate Business &amp; Commission Summary</h3>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="associate-business-report-table" caption="Associate Business Report">
                    <thead>
                        <tr>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name</th>
                            <th scope="col">Sponsor</th>
                            <th scope="col">Rank / Level</th>
                            <th scope="col">Bookings</th>
                            <th scope="col">Self Business (₹)</th>
                            <th scope="col">Commission Earned (₹)</th>
                            <th scope="col">Profile</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($associates as $assoc)
                            @php
                                $biz = $businessMap->get($assoc->id);
                                $comm = $commissionMap->get($assoc->id);
                            @endphp
                            <tr>
                                <th scope="row">{{ $assoc->associate_code }}</th>
                                <td data-label="Name" class="font-semibold text-[#001935]">{{ $assoc->user?->name }}</td>
                                <td data-label="Sponsor">{{ $assoc->sponsor?->associate_code ?? 'Root' }}</td>
                                <td data-label="Rank">{{ $assoc->isLeadershipAccount() ? $assoc->leadershipLabel() : ($assoc->rankSlab?->name ?? 'Standard') }}</td>
                                <td data-label="Bookings">{{ (int) ($biz->booking_count ?? 0) }}</td>
                                <td data-label="Self Business" class="font-bold text-[#034F2F]">₹{{ number_format((float) ($biz->total_business ?? 0), 2) }}</td>
                                <td data-label="Commission" class="font-bold text-[#c25500]">₹{{ number_format((float) ($comm->total_commission ?? 0), 2) }}</td>
                                <td data-label="Profile">
                                    <a href="{{ route('admin.associates.show', $assoc) }}" class="text-xs font-semibold text-[#EC7308] hover:underline">View →</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-500 py-8">No associate business records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($associates->hasPages())
                    <div class="pt-2">{{ $associates->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection
