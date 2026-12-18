@extends('layouts.admin')

@section('title', 'Customer Report — Customer Management')
@section('page-title', 'Customer Management — Customer Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.customers._nav')

        {{-- Summary Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#034F2F]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Customers</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#001935]">{{ $counts['total'] }}</div>
                <div class="text-xs text-emerald-700 mt-0.5">{{ $counts['active'] }} Active &middot; {{ $counts['inactive'] }} Inactive</div>
            </div>
            <div class="rounded-2xl border border-sky-200 bg-white p-4 shadow-2xs border-t-4 border-t-sky-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Booking Value</div>
                <div class="mt-1 text-2xl font-display font-bold text-sky-950">₹{{ number_format($counts['net_sales']) }}</div>
                <div class="text-xs text-sky-700 mt-0.5">Active plot bookings</div>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#009966]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Paid</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#034F2F]">₹{{ number_format($counts['paid_total']) }}</div>
                <div class="text-xs text-emerald-700 mt-0.5">Cleared installments</div>
            </div>
            <div class="rounded-2xl border border-orange-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#EC7308]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Pending Balance</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#c25500]">₹{{ number_format($counts['balance_due']) }}</div>
                <div class="text-xs text-amber-700 mt-0.5">Receivable from customers</div>
            </div>
        </section>

        {{-- Filter Bar --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Customers</h2>
                <a href="{{ route('admin.customers.create') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">+ Add Customer</a>
            </div>

            <form method="GET" action="{{ route('admin.customers.index') }}" class="p-4 grid gap-3 sm:grid-cols-4 items-end">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search Name / Mobile / Email / City</label>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Customer name, phone, city..." class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Account Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="ACTIVE" @selected($statusFilter === 'ACTIVE')>ACTIVE</option>
                        <option value="INACTIVE" @selected($statusFilter === 'INACTIVE')>INACTIVE</option>
                    </select>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <button type="submit" name="export" value="1" class="btn-saffron">Excel / CSV</button>
                    <a href="{{ route('admin.customers.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </section>

        {{-- Customers Report Table with Bookings, Plots & Payment Summary --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="p-4 space-y-4">
                <x-ui.table id="customers-report-table" :caption="'Customer Report & Booking Ledger (' . $customers->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Customer &amp; Contact</th>
                            <th scope="col">Bookings &amp; Plots</th>
                            <th scope="col">Paid / Net (₹)</th>
                            <th scope="col">Balance Due</th>
                            <th scope="col">Associate</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($customers as $index => $customer)
                            @php
                                $bInfo = $bookingsByCustomer[$customer->id] ?? ['bookings' => collect(), 'net_total' => 0, 'paid_total' => 0, 'balance_due' => 0];
                                $custBookings = $bInfo['bookings'];
                            @endphp
                            <tr>
                                <th scope="row">{{ $customers->firstItem() + $index }}</th>
                                <td data-label="Customer">
                                    <div class="flex items-center gap-2.5">
                                        @if ($customer->profile_photo_path)
                                            <img src="{{ route('profile.photo', $customer) }}" alt="{{ $customer->name }}" style="width: 36px; height: 36px;" class="rounded-full object-cover border border-emerald-200 shrink-0">
                                        @else
                                            <span style="width: 36px; height: 36px;" class="inline-flex items-center justify-center rounded-full bg-[#eaf7f0] text-xs font-bold text-[#034F2F] shrink-0">
                                                {{ strtoupper(substr($customer->name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="font-semibold text-[#001935]">{{ $customer->name }}</div>
                                            <div class="text-[11px] font-mono text-slate-600">{{ $customer->mobile }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $customer->email }}</div>
                                            <div class="mt-1 flex items-center gap-1.5">
                                                <span class="text-[10px] font-bold text-[#034F2F]">Profile: {{ $customer->profileCompletionPercent() }}%</span>
                                                @if ($customer->is_profile_locked)
                                                    <span class="rounded-full bg-amber-100 px-1.5 py-0.5 text-[9px] font-bold text-amber-900">LOCKED</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Bookings & Plots">
                                    @forelse ($custBookings as $bk)
                                        <div class="mb-1 last:mb-0 text-xs">
                                            <a href="{{ route('admin.bookings.ledger', ['booking_id' => $bk->booking_number]) }}" class="font-bold text-[#034F2F] hover:underline">
                                                {{ $bk->booking_number }}
                                            </a>
                                            <span class="text-slate-600">
                                                &middot; {{ $bk->plot?->project?->name }} / <strong>{{ $bk->plot?->plot_number }}</strong>
                                            </span>
                                        </div>
                                    @empty
                                        <span class="text-xs text-slate-400">No bookings yet</span>
                                    @endforelse
                                </td>
                                <td data-label="Paid / Net">
                                    <div class="font-bold text-[#034F2F]">₹{{ number_format($bInfo['paid_total']) }}</div>
                                    <div class="text-[11px] text-slate-500">of ₹{{ number_format($bInfo['net_total']) }}</div>
                                </td>
                                <td data-label="Balance">
                                    <span class="font-bold {{ $bInfo['balance_due'] > 0 ? 'text-[#c25500]' : 'text-emerald-700' }}">
                                        ₹{{ number_format($bInfo['balance_due']) }}
                                    </span>
                                </td>
                                <td data-label="Associate" class="text-xs">
                                    {{ $customer->referredByAssociate ? $customer->referredByAssociate->associate_code : 'Direct' }}
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <a href="{{ route('admin.customers.show', $customer) }}" class="btn-primary btn-sm">Profile &amp; Ledger →</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-500 py-8">No customers found.</td>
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
