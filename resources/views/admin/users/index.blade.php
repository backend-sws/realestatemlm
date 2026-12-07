@extends('layouts.admin')

@section('title', 'Users & Impersonation — ' . config('app.name'))
@section('page-title', 'All Users, Profiles & Impersonation')
@section('page-subtitle', 'Manage staff, associates, and customer accounts, inspect profiles, or enter any user panel via impersonation')

@section('content')
    <div class="space-y-5 w-full">
        {{-- Search & Filter Bar --}}
        <form method="GET" action="{{ route('admin.users.index') }}" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-wrap items-end gap-3">
            <div class="flex-1 min-w-[200px]">
                <label for="u-search" class="block text-xs font-semibold text-slate-700 mb-1">Search Name / Email / Mobile</label>
                <input id="u-search" name="search" type="text" value="{{ $search }}" placeholder="System Owner, sales@, 90000000..." class="form-control">
            </div>

            <div class="w-full sm:w-48">
                <label for="u-role" class="block text-xs font-semibold text-slate-700 mb-1">Role</label>
                <select id="u-role" name="role" class="form-control">
                    <option value="">All Roles</option>
                    @foreach ($roles as $role)
                        <option value="{{ $role->value }}" @selected($roleFilter === $role->value)>{{ $role->label() }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full sm:w-40">
                <label for="u-status" class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                <select id="u-status" name="status" class="form-control">
                    <option value="">All Statuses</option>
                    <option value="ACTIVE" @selected($statusFilter === 'ACTIVE')>ACTIVE</option>
                    <option value="INACTIVE" @selected($statusFilter === 'INACTIVE')>INACTIVE</option>
                    <option value="SUSPENDED" @selected($statusFilter === 'SUSPENDED')>SUSPENDED</option>
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-primary">Filter</button>
                <a href="{{ route('admin.users.index') }}" class="btn-secondary">Reset</a>
            </div>
        </form>

        {{-- Collapsible Create User Card --}}
        <details class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs">
            <summary class="cursor-pointer font-display text-sm font-bold text-slate-900 select-none">
                + Create New Staff / Customer Account
            </summary>

            <form method="POST" action="{{ route('admin.users.store') }}" class="mt-4 pt-4 border-t border-slate-100 grid gap-4 sm:grid-cols-2 lg:grid-cols-5 items-end">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                    <input name="name" type="text" required class="form-control" placeholder="e.g. Rakesh Sharma">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                    <input name="mobile" type="text" required class="form-control" placeholder="9876543210">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                    <input name="email" type="email" required class="form-control" placeholder="user@realestatemlm.test">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                    <select name="role" required class="form-control">
                        @foreach ($roles as $role)
                            @continue($role === \App\Enums\UserRole::Associate)
                            <option value="{{ $role->value }}">{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Password *</label>
                    <input name="password" type="password" required class="form-control" placeholder="Min 8 chars + number">
                </div>
                <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-between gap-3">
                    <span class="text-[11px] text-slate-500">Note: To add a sponsor-linked Associate, use <strong>Associates &amp; KYC</strong>.</span>
                    <button type="submit" class="btn-primary">Create User</button>
                </div>
            </form>
        </details>

        {{-- Users Table --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-slate-900">System Users ({{ $users->total() }})</h2>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2.5">User</th>
                            <th class="px-3 py-2.5">Contact</th>
                            <th class="px-3 py-2.5">Role</th>
                            <th class="px-3 py-2.5">Status</th>
                            <th class="px-3 py-2.5">Last Login</th>
                            <th class="px-3 py-2.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $u)
                            @php
                                $isCurrent = auth()->id() === $u->id;
                            @endphp
                            <tr class="hover:bg-slate-50/70">
                                <td class="px-3 py-3">
                                    <div class="font-bold text-slate-900">{{ $u->name }} @if ($isCurrent) <span class="text-[10px] font-semibold text-emerald-700">(You)</span> @endif</div>
                                    @if ($u->associate)
                                        <div class="text-[11px] font-mono text-emerald-800">{{ $u->associate->associate_code }} &middot; {{ $u->associate->referral_code }}</div>
                                    @endif
                                </td>
                                <td class="px-3 py-3">
                                    <div class="text-slate-800">{{ $u->email }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $u->mobile }}</div>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-800">
                                        {{ $u->role?->label() }}
                                    </span>
                                </td>
                                <td class="px-3 py-3">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $u->isActive() ? 'bg-emerald-100 text-emerald-900' : 'bg-rose-100 text-rose-900' }}">
                                        {{ $u->status }}
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-slate-600 whitespace-nowrap">
                                    {{ $u->last_login_at?->format('d M Y H:i') ?? 'Never' }}
                                </td>
                                <td class="px-3 py-3">
                                    <div class="flex flex-wrap items-center justify-end gap-2">
                                        <a href="{{ route('admin.users.show', $u) }}" class="btn-secondary btn-sm">
                                            Profile
                                        </a>
                                        @if (! $isCurrent && $u->isActive() && ! session()->has('impersonator_id'))
                                            <form method="POST" action="{{ route('admin.users.impersonate', $u) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg bg-amber-100 border border-amber-300 px-3 py-1.5 text-[11px] font-bold text-amber-950 hover:bg-amber-200 transition cursor-pointer">
                                                    Impersonate Panel
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-6 text-center text-slate-500">No users matched your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div>
                {{ $users->links() }}
            </div>
        </section>
    </div>
@endsection
