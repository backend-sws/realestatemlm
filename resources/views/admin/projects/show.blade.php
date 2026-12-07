@extends('layouts.admin')

@section('title', $project->name . ' — Plot Inventory')
@section('page-title', $project->project_code . ' — ' . $project->name)
@section('page-subtitle', $project->location . ' • RERA: ' . ($project->rera_number ?: $project->rera_status))

@section('content')
    <div class="space-y-6 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.projects.index') }}" class="btn-secondary btn-sm">← Back to Projects</a>
            <span class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-semibold text-emerald-900">
                Status: {{ $project->status }} • RERA: {{ $project->rera_status }}
            </span>
        </div>

        <search class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <form method="GET" action="{{ route('admin.projects.show', $project) }}" class="grid gap-4 sm:grid-cols-3 items-end">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Search Plot No. / Facing</label>
                    <input type="search" name="search" value="{{ $search }}" placeholder="A-101, East..." class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Status</label>
                    <select name="status" class="form-control">
                        <option value="">All Statuses</option>
                        @foreach ($plotStatuses as $st)
                            <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="{{ route('admin.projects.show', $project) }}" class="btn-secondary">Reset</a>
                </div>
            </form>
        </search>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-slate-900">Add Plot to Inventory</h2>
                <form method="POST" action="{{ route('admin.projects.plots.store', $project) }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-6 items-end" data-validate>
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Number *</label>
                        <input name="plot_number" type="text" required placeholder="A-101" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Area *</label>
                        <input name="area" type="number" step="0.01" required placeholder="1200" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Unit *</label>
                        <input name="unit" type="text" value="sq.ft" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Facing</label>
                        <input name="facing" type="text" placeholder="East" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Base Price (₹) *</label>
                        <input name="base_price" type="number" step="0.01" required placeholder="2000000" class="form-control">
                    </div>
                    <button type="submit" class="btn-primary">+ Add Plot</button>
                </form>
            </section>
        @endif

        <section class="space-y-4">
            <x-ui.table id="project-plots-table" :caption="'Plot Inventory (' . $plots->total() . ' Plots)'">
                <thead>
                    <tr>
                        <th scope="col">Plot No.</th>
                        <th scope="col">Area / Facing</th>
                        <th scope="col">Base Price (₹)</th>
                        <th scope="col">Status</th>
                        <th scope="col">Hold / Status / Edit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plots as $plot)
                        <tr>
                            <th scope="row">{{ $plot->plot_number }}</th>
                            <td data-label="Area">{{ number_format((float) $plot->area, 0) }} {{ $plot->unit }} {{ $plot->facing ? '• ' . $plot->facing : '' }}</td>
                            <td data-label="Base Price" class="font-semibold text-slate-900">₹{{ number_format((float) $plot->base_price) }}</td>
                            <td data-label="Status">
                                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-800">
                                    {{ $plot->status->label() }}
                                </span>
                                @if ($plot->hold_expires_at && $plot->status === \App\Enums\PlotStatus::Held)
                                    <div class="text-[11px] text-amber-800 mt-1">
                                        Held by {{ $plot->holder?->associate_code }} until {{ $plot->hold_expires_at->format('d M H:i') }}
                                    </div>
                                @endif
                            </td>
                            <td data-label="Actions">
                                @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" command="show-modal" commandfor="edit-plot-{{ $plot->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>

                                        @if ($plot->status === \App\Enums\PlotStatus::Available)
                                            <form method="POST" action="{{ route('admin.plots.hold', $plot) }}" class="flex items-center gap-1">
                                                @csrf
                                                <select name="associate_id" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                                    @foreach ($associates as $assoc)
                                                        <option value="{{ $assoc->id }}">{{ $assoc->associate_code }}</option>
                                                    @endforeach
                                                </select>
                                                <button type="submit" class="rounded-lg bg-amber-700 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-amber-800 cursor-pointer">Hold 48h</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.plots.status.update', $plot) }}" class="flex items-center gap-1">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                                @foreach ($plotStatuses as $st)
                                                    <option value="{{ $st->value }}" @selected($plot->status === $st)>{{ $st->value }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="reason" required placeholder="Reason" class="rounded-lg border border-slate-300 px-2 py-1.5 text-xs w-28">
                                            <button type="submit" class="btn-primary btn-sm">Set</button>
                                        </form>
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-slate-500 py-8">No plots matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            @if ($plots->hasPages())
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                    {{ $plots->links() }}
                </div>
            @endif
        </section>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
            @foreach ($plots as $plot)
                <x-ui.modal id="edit-plot-{{ $plot->id }}" :title="'Edit Plot — ' . $plot->plot_number">
                    <form method="POST" action="{{ route('admin.plots.update', $plot) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Number *</label>
                                <input type="text" name="plot_number" value="{{ $plot->plot_number }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Area *</label>
                                <input type="number" step="0.01" name="area" value="{{ $plot->area }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Unit *</label>
                                <input type="text" name="unit" value="{{ $plot->unit }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Facing</label>
                                <input type="text" name="facing" value="{{ $plot->facing }}" class="form-control">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Base Price (₹) *</label>
                                <input type="number" step="0.01" name="base_price" value="{{ $plot->base_price }}" required class="form-control">
                                <p class="text-[11px] text-slate-500 mt-1">Changing price automatically logs an entry in Plot Price History.</p>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Update *</label>
                                <input type="text" name="reason" required placeholder="e.g. Revised east-facing corner rate" class="form-control">
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Update Plot</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
        @endif
    </div>
@endsection
