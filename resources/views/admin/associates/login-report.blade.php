@extends('layouts.admin')

@section('title', 'Associate Login Report — ' . config('app.name'))
@section('page-title', 'Associate Login Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Search Criteria</h2>
            </div>

            <form method="GET" action="{{ route('admin.associates.login-report') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="lr-name" class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
                        <input id="lr-name" name="name" type="text" value="{{ $name }}" placeholder="Associate Name" class="form-control">
                    </div>
                    <div>
                        <label for="lr-mobile" class="block text-xs font-semibold text-slate-700 mb-1">Mobile</label>
                        <input id="lr-mobile" name="mobile" type="text" value="{{ $mobile }}" placeholder="Mobile Number" class="form-control">
                    </div>
                    <div>
                        <label for="lr-assoc-id" class="block text-xs font-semibold text-slate-700 mb-1">Associate Id</label>
                        <input id="lr-assoc-id" name="associate_id" type="text" value="{{ $associateId }}" placeholder="e.g. RE-1001" class="form-control font-mono">
                    </div>
                    <div>
                        <label for="lr-from" class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                        <input id="lr-from" name="from_date" type="date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label for="lr-to" class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                        <input id="lr-to" name="to_date" type="date" value="{{ $toDate }}" class="form-control">
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.associates.login-report') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Associate List ({{ $associates->total() }})</h2>
            </div>

            <div class="p-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5 text-left">#</th>
                            <th class="px-3 py-2.5 text-left">Associate ID</th>
                            <th class="px-3 py-2.5 text-left">Name</th>
                            <th class="px-3 py-2.5 text-left">Mobile</th>
                            <th class="px-3 py-2.5 text-left">Email</th>
                            <th class="px-3 py-2.5 text-left">Last Login</th>
                            <th class="px-3 py-2.5 text-left">Status</th>
                            <th class="px-3 py-2.5 text-left">Joined On</th>
                            <th class="px-3 py-2.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($associates as $assoc)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-medium">{{ ($associates->currentPage() - 1) * $associates->perPage() + $loop->iteration }}</td>
                                <td class="px-3 py-2.5 font-mono font-bold text-[#034F2F]">{{ $assoc->associate_code }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $assoc->user?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $assoc->user?->mobile ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $assoc->user?->email ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-700">{{ $assoc->user?->last_login_at?->format('d M Y H:i') ?? 'Never Logged In' }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ strtoupper((string) $assoc->user?->status) === 'ACTIVE' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800' }}">
                                        {{ $assoc->user?->status ?? $assoc->status }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 font-mono text-slate-500">{{ $assoc->created_at?->format('d M Y') }}</td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap space-x-1.5">
                                    <a href="{{ route('admin.associates.show', $assoc) }}" class="btn-secondary btn-sm">Profile</a>
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin) && $assoc->user)
                                        <form method="POST" action="{{ route('admin.users.impersonate', $assoc->user) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="btn-primary btn-sm">Login As</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-8 text-center text-slate-500">No associates matched your search criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $associates->links() }}
                </div>
            </div>
        </section>
    </div>
@endsection
