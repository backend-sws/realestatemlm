@extends('layouts.admin')

@section('title', $profileUser->name . ' Profile — ' . config('app.name'))
@section('page-title', 'User Profile: ' . $profileUser->name)
@section('page-subtitle', $profileUser->role?->label() . ' (' . $profileUser->email . ')')

@section('content')
    @php
        $isSelf = auth()->id() === $profileUser->id;
    @endphp

    <div class="space-y-5 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.users.index') }}" class="btn-secondary btn-sm">
                ← Back to All Users
            </a>

            @if (! $isSelf && $profileUser->isActive() && ! session()->has('impersonator_id'))
                <form method="POST" action="{{ route('admin.users.impersonate', $profileUser) }}">
                    @csrf
                    <button type="submit" class="rounded-xl bg-amber-400 border border-amber-500 px-4 py-2 text-xs font-bold text-amber-950 shadow-xs hover:bg-amber-300 transition cursor-pointer">
                        Open {{ $profileUser->name }}'s Panel (Impersonate)
                    </button>
                </form>
            @endif
        </div>

        {{-- Overview Cards --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Account Role</div>
                <div class="mt-1 text-lg font-bold text-slate-900">{{ $profileUser->role?->label() }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Account Status</div>
                <div class="mt-1 text-lg font-bold {{ $profileUser->isActive() ? 'text-emerald-700' : 'text-rose-700' }}">{{ $profileUser->status }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Last Login</div>
                <div class="mt-1 text-sm font-bold text-slate-900">{{ $profileUser->last_login_at?->format('d M Y, h:i A') ?? 'Never' }}</div>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-xs font-semibold text-slate-500">Joined On</div>
                <div class="mt-1 text-sm font-bold text-slate-900">{{ $profileUser->created_at?->format('d M Y') }}</div>
            </div>
        </section>

        @if ($profileUser->associate)
            <section class="rounded-2xl border border-emerald-200 bg-emerald-50/40 p-5 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-sm font-bold text-emerald-950">Linked Associate Account</h2>
                    <p class="text-xs text-slate-700 mt-1">
                        Code: <strong class="font-mono">{{ $profileUser->associate->associate_code }}</strong> &middot;
                        Referral: <strong class="font-mono">{{ $profileUser->associate->referral_code }}</strong> &middot;
                        KYC: <strong>{{ $profileUser->associate->kyc_status->label() }}</strong>
                        @if ($profileUser->associate->sponsor)
                            &middot; Sponsor: <strong>{{ $profileUser->associate->sponsor->associate_code }} ({{ $profileUser->associate->sponsor->user?->name }})</strong>
                        @endif
                    </p>
                </div>
                <a href="{{ route('admin.associates.show', $profileUser->associate) }}" class="btn-secondary btn-sm">
                    Open Associates &amp; KYC Profile
                </a>
            </section>
        @elseif ($profileUser->role === \App\Enums\UserRole::Customer)
            <section class="rounded-2xl border border-sky-200 bg-sky-50/40 p-5">
                <h2 class="text-sm font-bold text-sky-950">Customer Buyer Summary</h2>
                <p class="text-xs text-slate-700 mt-1">
                    Linked Plot Bookings matching mobile (<span class="font-mono">{{ $profileUser->mobile }}</span>) or email (<span class="font-mono">{{ $profileUser->email }}</span>): <strong>{{ $customerBookingsCount }}</strong>
                </p>
            </section>
        @endif

        {{-- Edit Profile & Role/Password Reset Form --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <h2 class="text-base font-bold text-slate-900">Edit User Profile &amp; Permissions</h2>

            <form method="POST" action="{{ route('admin.users.update', $profileUser) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                    <input name="name" type="text" value="{{ old('name', $profileUser->name) }}" required class="form-control">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                    <input name="mobile" type="text" value="{{ old('mobile', $profileUser->mobile) }}" required class="form-control">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email *</label>
                    <input name="email" type="email" value="{{ old('email', $profileUser->email) }}" required class="form-control">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Role *</label>
                    <select name="role" required class="form-control">
                        @foreach ($roles as $role)
                            <option value="{{ $role->value }}" @selected(old('role', $profileUser->role?->value) === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                    <select name="status" required class="form-control">
                        <option value="ACTIVE" @selected(old('status', $profileUser->status) === 'ACTIVE')>ACTIVE</option>
                        <option value="INACTIVE" @selected(old('status', $profileUser->status) === 'INACTIVE')>INACTIVE</option>
                        <option value="SUSPENDED" @selected(old('status', $profileUser->status) === 'SUSPENDED')>SUSPENDED</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Reset Password (Optional)</label>
                    <input name="password" type="password" placeholder="Leave blank to keep current" class="form-control">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Update Reason *</label>
                    <input name="reason" type="text" required placeholder="e.g. Role update or password reset requested" class="form-control">
                </div>

                <div class="sm:col-span-2 lg:col-span-3">
                    <button type="submit" class="btn-primary">Save User Profile</button>
                </div>
            </form>
        </section>

        {{-- User Activity History --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-3">
            <h2 class="text-base font-bold text-slate-900">Recent Activity by {{ $profileUser->name }}</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-left text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Date &amp; Time</th>
                            <th class="px-3 py-2">Action</th>
                            <th class="px-3 py-2">Details / Reason</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($recentActivity as $log)
                            <tr>
                                <td class="px-3 py-2 text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-3 py-2 font-mono text-[11px] text-emerald-800">{{ $log->action }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $log->reason ?: (class_basename((string) $log->entity_type) . ' #' . $log->entity_id) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-3 py-4 text-center text-slate-500">No activity recorded for this user yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
