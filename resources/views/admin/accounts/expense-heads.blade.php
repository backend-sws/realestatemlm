@extends('layouts.admin')

@section('title', 'Add Expense Head — ' . config('app.name'))
@section('page-title', 'Add Expense Head')
@section('page-subtitle', 'Dashboard › Accounts › Add Expense Head')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Add Expense Head</h2>
            </div>
            <form method="POST" action="{{ route('admin.accounts.expense-heads.store') }}" class="p-6 space-y-4">
                @csrf
                <div class="max-w-md">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Head Name *</label>
                    <input type="text" name="name" value="{{ old('name') }}" required placeholder="e.g., Rent, Development, Fuel, Office" class="form-control">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.accounts.expense-heads') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <x-ui.table id="expense-heads-table" caption="Expense Head List">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Head Name</th>
                    <th scope="col">Entries</th>
                    <th scope="col">Total Spent (₹)</th>
                    <th scope="col">Status</th>
                    <th scope="col">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($heads as $idx => $head)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <th scope="row" class="font-semibold">{{ $head->name }}</th>
                        <td>{{ $head->expenses_count }}</td>
                        <td>₹{{ number_format((float) ($head->expenses_sum_amount ?? 0), 2) }}</td>
                        <td>
                            <span class="rounded-full px-2.5 py-0.5 text-xs font-bold {{ $head->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                {{ $head->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.accounts.expense-heads.update', $head) }}" class="flex items-center gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="name" value="{{ $head->name }}" class="form-control !py-1 !text-xs w-40">
                                <input type="hidden" name="is_active" value="{{ $head->is_active ? '1' : '0' }}">
                                <button type="submit" class="btn-outline btn-xs">Update</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-500">No expense heads added yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
