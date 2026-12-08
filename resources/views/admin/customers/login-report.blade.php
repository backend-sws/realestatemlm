@extends('layouts.admin')

@section('title', 'Customer Login Report — Customer Management')
@section('page-title', 'Customer Management — Customer Login Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.customers._nav')

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Customer Login &amp; Access Report</h2>
            </div>

            <form method="GET" action="{{ route('admin.customers.login-report') }}" class="p-4 grid gap-3 sm:grid-cols-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search Name / Mobile / Email</label>
                    <input type="search" name="search" value="{{ $search }}" class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="ACTIVE" @selected($statusFilter === 'ACTIVE')>ACTIVE</option>
                        <option value="INACTIVE" @selected($statusFilter === 'INACTIVE')>INACTIVE</option>
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('admin.customers.login-report') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="p-4 space-y-4">
                <x-ui.table id="customer-login-report-table" caption="Customer Login Activity">
                    <thead>
                        <tr>
                            <th scope="col">Customer</th>
                            <th scope="col">Login Email / Mobile</th>
                            <th scope="col">Joined On</th>
                            <th scope="col">Last Login</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $customer)
                            <tr>
                                <th scope="row">{{ $customer->name }}</th>
                                <td data-label="Credentials">
                                    <div class="text-xs font-semibold">{{ $customer->email }}</div>
                                    <div class="text-[11px] font-mono text-slate-500">{{ $customer->mobile }}</div>
                                </td>
                                <td data-label="Joined">{{ $customer->created_at?->format('d M Y') }}</td>
                                <td data-label="Last Login">{{ $customer->last_login_at?->format('d M Y H:i') ?? 'Never Logged In' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ strtoupper((string) $customer->status) === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $customer->status }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                                            <form method="POST" action="{{ route('admin.customers.toggle-status', $customer) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="btn-secondary btn-sm">
                                                    {{ strtoupper((string) $customer->status) === 'ACTIVE' ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        @endif
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn-primary btn-sm">Profile →</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-8">No customer login records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($customers->hasPages())
                    <div class="pt-2">{{ $customers->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection
