@extends('layouts.admin')

@section('title', 'Add Expense — ' . config('app.name'))
@section('page-title', 'Add Expense')
@section('page-subtitle', 'Dashboard › Accounts › Add Expense')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Add Expense</h2>
            </div>
            <form method="POST" action="{{ route('admin.accounts.expenses.store') }}" class="p-6 space-y-5">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Expense Date *</label>
                        <input type="date" name="expense_date" value="{{ old('expense_date', now()->format('Y-m-d')) }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Head *</label>
                        <select name="expense_head_id" required class="form-control">
                            <option value="">Select Head</option>
                            @foreach ($heads as $head)
                                <option value="{{ $head->id }}" @selected((string) old('expense_head_id') === (string) $head->id)>{{ $head->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Amount (₹) *</label>
                        <input type="number" step="0.01" min="1" name="amount" value="{{ old('amount') }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Remark</label>
                        <input type="text" name="remark" value="{{ old('remark') }}" placeholder="Expense details / voucher note" class="form-control">
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100">
                    <h3 class="text-sm font-bold text-slate-800 mb-3">Payment Details</h3>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Payment Mode *</label>
                            <select name="payment_mode" required class="form-control">
                                <option value="">Select</option>
                                @foreach (['Cash', 'Bank Transfer', 'UPI', 'Cheque', 'Card'] as $mode)
                                    <option value="{{ $mode }}" @selected(old('payment_mode') === $mode)>{{ $mode }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Transaction ID</label>
                            <input type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="UTR / Cheque / Receipt No." class="form-control">
                        </div>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.accounts.expenses.create') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <x-ui.table id="recent-expenses-table" caption="Recent Expenses">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Date</th>
                    <th scope="col">Expense Head</th>
                    <th scope="col">Amount (₹)</th>
                    <th scope="col">Mode</th>
                    <th scope="col">Transaction ID</th>
                    <th scope="col">Remark</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentExpenses as $idx => $expense)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td>{{ $expense->expense_date?->format('d-m-Y') }}</td>
                        <th scope="row">{{ $expense->head?->name }}</th>
                        <td class="font-bold text-rose-700">₹{{ number_format((float) $expense->amount, 2) }}</td>
                        <td>{{ $expense->payment_mode }}</td>
                        <td class="font-mono text-xs">{{ $expense->transaction_id ?? '—' }}</td>
                        <td class="text-xs text-slate-600">{{ $expense->remark ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center py-8 text-slate-500">No expenses recorded yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
