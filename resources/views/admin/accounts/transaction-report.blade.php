@extends('layouts.admin')

@section('title', 'Transaction Report — ' . config('app.name'))
@section('page-title', 'Transaction Report')
@section('page-subtitle', 'Dashboard › Accounts › Transaction Report')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Total Credits</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($totalCredit, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-rose-600 to-pink-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-100">Total Debits</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($totalDebit, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-300">Transactions Found</p>
                <p class="mt-2 text-2xl font-bold">{{ $transactions->count() }}</p>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Search Criteria</h2>
            </div>
            <form method="GET" action="{{ route('admin.accounts.transaction-report') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">User Id / Associate Id</label>
                        <input type="text" name="user_id" value="{{ $userIdFilter }}" placeholder="e.g., RE-1001 or Name" class="form-control">
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.accounts.transaction-report') }}" class="btn-danger">Cancel</a>
                    <a href="{{ route('admin.accounts.transaction-report', array_filter(['from_date' => $fromDate, 'to_date' => $toDate, 'user_id' => $userIdFilter, 'export' => 'csv'])) }}" class="btn-outline">Excel (CSV)</a>
                </div>
            </form>
        </section>

        <x-ui.table id="accounts-transaction-report-table" caption="Transaction Report">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Date</th>
                    <th scope="col">Ref No.</th>
                    <th scope="col">User / ID</th>
                    <th scope="col">Name</th>
                    <th scope="col">Type</th>
                    <th scope="col">Dr / Cr</th>
                    <th scope="col">Amount (₹)</th>
                    <th scope="col">Mode</th>
                    <th scope="col">Txn ID</th>
                    <th scope="col">Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($transactions as $idx => $txn)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $txn['date'] }}</td>
                        <th scope="row" class="font-mono text-xs">{{ $txn['ref'] }}</th>
                        <td class="font-mono text-xs">{{ $txn['user_code'] }}</td>
                        <td>{{ $txn['user_name'] }}</td>
                        <td>{{ $txn['type'] }}</td>
                        <td>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $txn['direction'] === 'CREDIT' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                {{ $txn['direction'] }}
                            </span>
                        </td>
                        <td class="font-bold {{ $txn['direction'] === 'CREDIT' ? 'text-emerald-700' : 'text-rose-700' }}">₹{{ number_format((float) $txn['amount'], 2) }}</td>
                        <td>{{ $txn['mode'] }}</td>
                        <td class="font-mono text-xs">{{ $txn['txn_id'] }}</td>
                        <td class="text-xs text-slate-600">{{ $txn['remark'] }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-8 text-slate-500">No transactions found for the selected criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
