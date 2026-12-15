@php
    $isDirect = (bool) ($directOnly ?? false);
@endphp
@extends('layouts.admin')

@section('title', ($isDirect ? 'Direct Downline Report' : 'Downline Report') . ' — Associate Management')
@section('page-title', 'Associate Management — ' . ($isDirect ? 'Direct Downline Report' : 'Downline Report'))

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">
                    Select Associate for {{ $isDirect ? 'Direct Downline (Level 1)' : 'Downline Report' }}
                </h2>
            </div>

            <form method="GET" action="{{ route($isDirect ? 'admin.associates.direct-downline' : 'admin.associates.downline-report') }}" class="p-4 grid gap-3 sm:grid-cols-3 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Associate</label>
                    <select name="associate_id" class="form-control">
                        @foreach ($associates as $assoc)
                            <option value="{{ $assoc->id }}" @selected($selectedId === $assoc->id)>
                                {{ $assoc->associate_code }} — {{ $assoc->user?->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <button type="submit" class="btn-primary">{{ $isDirect ? 'View Direct Downlines' : 'View Downlines' }}</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">
                    {{ $isDirect ? 'Direct Sponsored Associates' : 'Downline Network' }} {{ $selectedAssociate ? '— ' . $selectedAssociate->associate_code . ' (' . $selectedAssociate->user?->name . ')' : '' }}
                </h3>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-bold text-[#034F2F] border border-emerald-200">
                    {{ $downlineRows->count() }} {{ $isDirect ? 'Direct Member(s)' : 'Downline(s)' }}
                </span>
            </div>

            <div class="p-4">
                <x-ui.table id="downline-report-table" data-no-pagination="true" caption="Multi-level Downline Members">
                    <thead>
                        <tr>
                            <th scope="col">Level</th>
                            <th scope="col">Associate ID</th>
                            <th scope="col">Name &amp; Mobile</th>
                            <th scope="col">Rank &amp; %</th>
                            <th scope="col">Sponsor</th>
                            <th scope="col">Self Business (₹)</th>
                            <th scope="col">KYC</th>
                            <th scope="col">Profile</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($downlineRows as $row)
                            @php $member = $row['associate']; @endphp
                            <tr>
                                <th scope="row">
                                    <span class="rounded-full bg-[#fff7ed] border border-orange-200 px-2.5 py-0.5 text-xs font-bold text-[#c25500]">
                                        Level {{ $row['level'] }}
                                    </span>
                                </th>
                                <td data-label="Associate ID" class="font-bold text-[#034F2F]">{{ $member->associate_code }}</td>
                                <td data-label="Name">
                                    <div class="font-semibold text-[#001935]">{{ $member->user?->name }}</div>
                                    <div class="text-xs text-slate-500">{{ $member->user?->mobile }}</div>
                                </td>
                                <td data-label="Rank">
                                    @if ($member->isLeadershipAccount())
                                        <span class="rounded-full bg-amber-50 border border-amber-200 px-2 py-0.5 text-[11px] font-bold text-amber-900">
                                            {{ $member->leadershipLabel() }}
                                        </span>
                                    @else
                                        <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[11px] font-bold text-indigo-900">
                                            {{ $member->rankSlab?->name ?? 'Default' }} ({{ number_format((float) ($member->rankSlab?->commission_rate ?? 0), 2) }}%)
                                        </span>
                                    @endif
                                </td>
                                <td data-label="Sponsor">{{ $member->sponsor?->associate_code ?? 'Root' }}</td>
                                <td data-label="Self Business" class="font-semibold">₹{{ number_format($row['self_business'], 2) }}</td>
                                <td data-label="KYC">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $member->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $member->kyc_status->label() }}
                                    </span>
                                </td>
                                <td data-label="Profile">
                                    <a href="{{ route('admin.associates.show', $member) }}" class="text-xs font-semibold text-[#EC7308] hover:underline">View →</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-500 py-8">No downline associates found under this member.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        </section>
    </div>
@endsection
