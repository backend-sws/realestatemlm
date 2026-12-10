@extends('layouts.admin')

@section('title', 'Associate KYC Report — Associate Management')
@section('page-title', 'Associate Management — Associate KYC Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        {{-- KYC Summary Strip --}}
        <section class="grid gap-4 sm:grid-cols-3">
            <a href="{{ route('admin.associates.kyc-report', ['kyc_status' => 'PENDING']) }}" class="rounded-2xl border border-amber-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#EC7308] hover:shadow-sm transition">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pending Verification</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#c25500]">{{ $counts['pending'] }}</div>
                <div class="text-xs text-amber-700 mt-0.5">Click to filter pending KYC →</div>
            </a>
            <a href="{{ route('admin.associates.kyc-report', ['kyc_status' => 'VERIFIED']) }}" class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#009966] hover:shadow-sm transition">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Verified / Approved</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#034F2F]">{{ $counts['verified'] }}</div>
                <div class="text-xs text-emerald-700 mt-0.5">Eligible for payouts →</div>
            </a>
            <a href="{{ route('admin.associates.kyc-report', ['kyc_status' => 'REJECTED']) }}" class="rounded-2xl border border-rose-200 bg-white p-4 shadow-2xs border-t-4 border-t-rose-600 hover:shadow-sm transition">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Rejected KYC</div>
                <div class="mt-1 text-2xl font-display font-bold text-rose-700">{{ $counts['rejected'] }}</div>
                <div class="text-xs text-rose-600 mt-0.5">Needs re-submission →</div>
            </a>
        </section>

        {{-- Search & Filter --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">KYC Verification Queue</h2>
            </div>

            <form method="GET" action="{{ route('admin.associates.kyc-report') }}" class="p-4 grid gap-3 sm:grid-cols-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search ID / Name / Mobile</label>
                    <input type="search" name="search" value="{{ $search }}" placeholder="RE-1001..." class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">KYC Status</label>
                    <select name="kyc_status" class="form-control">
                        <option value="">All KYC Statuses</option>
                        @foreach ($kycStatuses as $st)
                            <option value="{{ $st->value }}" @selected($kycFilter === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2 pb-2">
                    <input id="kyc-docs-only" type="checkbox" name="docs_only" value="1" @checked($docsOnly) class="accent-emerald-700">
                    <label for="kyc-docs-only" class="text-xs font-semibold text-slate-700">Uploaded Docs Only</label>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('admin.associates.kyc-report') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </section>

        {{-- KYC Queue Table --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="p-4 space-y-4">
                <x-ui.table id="associate-kyc-report-table" caption="Associate KYC & Bank Verification Report">
                    <thead>
                        <tr>
                            <th scope="col">Associate</th>
                            <th scope="col">Bank &amp; IFSC</th>
                            <th scope="col">Uploaded Documents</th>
                            <th scope="col">KYC Status &amp; Reason</th>
                            <th scope="col">Quick Verify / Profile</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($associates as $assoc)
                            <tr>
                                <th scope="row">
                                    <div class="font-bold text-[#001935]">{{ $assoc->associate_code }}</div>
                                    <div class="text-xs font-medium text-slate-700">{{ $assoc->user?->name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $assoc->user?->mobile }}</div>
                                </th>
                                <td data-label="Bank & IFSC">
                                    <div class="text-xs font-semibold">{{ $assoc->bank_name ?: '—' }} {{ $assoc->branch_name ? '(' . $assoc->branch_name . ')' : '' }}</div>
                                    <div class="text-[11px] font-mono text-slate-500">IFSC: {{ $assoc->ifsc_code ?: '—' }} &middot; {{ $assoc->account_type ?: 'Savings' }}</div>
                                </td>
                                <td data-label="Uploaded Documents">
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($assoc->pan_document_path)
                                            <a href="{{ route('documents.kyc', ['associate' => $assoc, 'type' => 'pan']) }}" class="rounded-lg border border-sky-200 bg-sky-50 px-2 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">PAN ↓</a>
                                        @endif
                                        @if ($assoc->aadhar_document_path)
                                            <a href="{{ route('documents.kyc', ['associate' => $assoc, 'type' => 'aadhar']) }}" class="rounded-lg border border-violet-200 bg-violet-50 px-2 py-1 text-[11px] font-semibold text-violet-800 hover:bg-violet-100">Aadhaar ↓</a>
                                        @endif
                                        @if ($assoc->bank_proof_path)
                                            <a href="{{ route('documents.kyc', ['associate' => $assoc, 'type' => 'bank']) }}" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2 py-1 text-[11px] font-semibold text-emerald-800 hover:bg-emerald-100">Bank ↓</a>
                                        @endif
                                        @if (! $assoc->pan_document_path && ! $assoc->aadhar_document_path && ! $assoc->bank_proof_path)
                                            <span class="text-xs text-slate-400">No files uploaded</span>
                                        @endif
                                    </div>
                                </td>
                                <td data-label="KYC Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $assoc->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-100 text-emerald-800' : ($assoc->kyc_status === \App\Enums\KycStatus::Rejected ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800') }}">
                                        {{ $assoc->kyc_status->label() }}
                                    </span>
                                    @if ($assoc->kyc_rejection_reason)
                                        <div class="mt-1 text-[11px] text-rose-700 max-w-[200px]">{{ $assoc->kyc_rejection_reason }}</div>
                                    @endif
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if (auth()->user()->canAccess('btn.approve') && auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
                                            @if ($assoc->kyc_status !== \App\Enums\KycStatus::Verified)
                                                <button type="button" command="show-modal" commandfor="kyc-approve-{{ $assoc->id }}" class="btn-primary btn-sm">Approve</button>
                                            @endif
                                            @if ($assoc->kyc_status !== \App\Enums\KycStatus::Rejected)
                                                <button type="button" command="show-modal" commandfor="kyc-reject-{{ $assoc->id }}" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 cursor-pointer">Reject</button>
                                            @endif
                                        @endif
                                        <a href="{{ route('admin.associates.show', $assoc) }}" class="btn-secondary btn-sm">Profile →</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No associates matched this KYC filter.</td>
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

    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::FinanceAdmin))
        @foreach ($associates as $assoc)
            <x-ui.modal :id="'kyc-approve-' . $assoc->id" :title="'Approve KYC — ' . $assoc->associate_code">
                <form method="POST" action="{{ route('admin.associates.kyc-decision', $assoc) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="kyc_status" value="VERIFIED">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Verification Note *</label>
                        <input name="reason" type="text" required value="PAN & bank proof verified by Admin" class="form-control">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-primary">Confirm KYC Approval</button>
                    </div>
                </form>
            </x-ui.modal>

            <x-ui.modal :id="'kyc-reject-' . $assoc->id" :title="'Reject KYC — ' . $assoc->associate_code">
                <form method="POST" action="{{ route('admin.associates.kyc-decision', $assoc) }}" class="space-y-4">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="kyc_status" value="REJECTED">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Rejection Reason (Shown to Associate) *</label>
                        <input name="reason" type="text" required placeholder="e.g. Blurred PAN or mismatched bank name" class="form-control">
                    </div>
                    <div class="flex justify-end">
                        <button type="submit" class="btn-danger">Confirm Rejection</button>
                    </div>
                </form>
            </x-ui.modal>
        @endforeach
    @endif
@endsection
