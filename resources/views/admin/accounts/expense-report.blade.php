@extends('layouts.admin')

@section('title', 'Expense Report — ' . config('app.name'))
@section('page-title', 'Expense Report')
@section('page-subtitle', 'Dashboard › Accounts › Expense Report')

@section('content')
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl bg-gradient-to-br from-rose-600 to-pink-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-rose-100">Total Filtered Expense</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($totalExpense, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-300">Expense Entries</p>
                <p class="mt-2 text-2xl font-bold">{{ $expenses->count() }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-100">Active Expense Heads</p>
                <p class="mt-2 text-2xl font-bold">{{ $heads->where('is_active', true)->count() }}</p>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Search Criteria</h2>
            </div>
            <form method="GET" action="{{ route('admin.accounts.expense-report') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Expense Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Expense Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Head</label>
                        <select name="expense_head_id" class="form-control">
                            <option value="">All Heads</option>
                            @foreach ($heads as $head)
                                <option value="{{ $head->id }}" @selected((string) $headId === (string) $head->id)>{{ $head->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.accounts.expense-report') }}" class="btn-danger">Cancel</a>
                    <a href="{{ route('admin.accounts.expense-report', array_filter(['from_date' => $fromDate, 'to_date' => $toDate, 'expense_head_id' => $headId, 'export' => 'csv'])) }}" class="btn-outline">Excel (CSV)</a>
                </div>
            </form>
        </section>

        <x-ui.table id="expense-report-table" caption="Expense Report">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Expense Date</th>
                    <th scope="col">Expense Head</th>
                    <th scope="col">Amount (₹)</th>
                    <th scope="col">Payment Mode</th>
                    <th scope="col">Transaction ID</th>
                    <th scope="col">Remark</th>
                    <th scope="col">Added By</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($expenses as $idx => $expense)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $expense->expense_date?->format('d-m-Y') }}</td>
                        <th scope="row">{{ $expense->head?->name }}</th>
                        <td class="font-bold text-rose-700">₹{{ number_format((float) $expense->amount, 2) }}</td>
                        <td>{{ $expense->payment_mode }}</td>
                        <td class="font-mono text-xs">{{ $expense->transaction_id ?? '—' }}</td>
                        <td class="text-xs text-slate-600">{{ $expense->remark ?? '—' }}</td>
                        <td>{{ $expense->creator?->name ?? 'Admin' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="text-center py-8 text-slate-500">No expense records match your search criteria.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
