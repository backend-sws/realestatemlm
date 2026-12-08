@extends('layouts.admin')

@section('title', 'Plot Hold Report — Plot Management')
@section('page-title', 'Plot Management — Plot Hold Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        {{-- Filters --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Plot Hold Report — Search</h2>
                <a href="{{ route('admin.plot-management.hold') }}" class="btn-saffron btn-sm">+ Hold New Plot</a>
            </div>
            <form method="GET" action="{{ route('admin.plot-management.hold-report') }}" class="p-4 grid gap-3 sm:grid-cols-4 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Project</label>
                    <select name="project_id" class="form-control">
                        <option value="">All Projects</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected($projectId === $project->id)>{{ $project->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Hold Status</label>
                    <select name="status" class="form-control">
                        <option value="">All</option>
                        <option value="ACTIVE" @selected($statusFilter === 'ACTIVE')>Active Hold</option>
                        <option value="RELEASED" @selected($statusFilter === 'RELEASED')>Released</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Customer / Mobile / Plot</label>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Name, mobile, plot..." class="form-control">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('admin.plot-management.hold-report') }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </section>

        {{-- Hold Table --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">Held Plots ({{ $holds->total() }})</h3>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="plot-hold-report-table" caption="Plot Hold Report">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Request Date</th>
                            <th scope="col">Customer Name</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Project / Block / Plot</th>
                            <th scope="col">City / State</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($holds as $index => $hold)
                            <tr>
                                <th scope="row">{{ $holds->firstItem() + $index }}</th>
                                <td data-label="Request Date">{{ $hold->request_date?->format('d M Y') }}</td>
                                <td data-label="Customer Name" class="font-semibold text-[#001935]">
                                    {{ $hold->customer_name }}
                                    @if ($hold->father_husband_name)
                                        <span class="block text-[11px] font-normal text-slate-500">C/O {{ $hold->father_husband_name }}</span>
                                    @endif
                                </td>
                                <td data-label="Mobile">{{ $hold->mobile }}</td>
                                <td data-label="Plot">
                                    <span class="font-semibold text-[#034F2F]">{{ $hold->project?->name }}</span>
                                    <span class="block text-xs text-slate-600">
                                        Block {{ $hold->block?->name ?? $hold->plot?->block_sector ?? '—' }} &middot; Plot {{ $hold->plot?->plot_number }}
                                    </span>
                                </td>
                                <td data-label="City / State">{{ trim(($hold->city ?? '') . ($hold->state ? ', ' . $hold->state : ''), ', ') ?: '—' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $hold->status === 'ACTIVE' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $hold->status }}
                                    </span>
                                </td>
                                <td data-label="Action">
                                    @if ($hold->status === 'ACTIVE')
                                        <form method="POST" action="{{ route('admin.plot-management.hold.release', $hold) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-secondary btn-sm">Release Hold</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Released</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-500 py-8">No plot holds recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($holds->hasPages())
                    <div class="pt-2">{{ $holds->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection
