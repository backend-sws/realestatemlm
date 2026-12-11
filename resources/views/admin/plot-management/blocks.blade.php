@extends('layouts.admin')

@section('title', 'Add Block — Plot Management')
@section('page-title', 'Plot Management — Add Block')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        {{-- Add / Edit Block Form --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">
                        {{ $editingBlock ? 'Edit Block: ' . $editingBlock->name : 'Add Block' }}
                    </h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Create sectors or blocks (e.g. A, B, C, ARL-A) inside a project</p>
                </div>
                @if ($editingBlock)
                    <a href="{{ route('admin.plot-management.blocks') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                        + New Block
                    </a>
                @endif
            </div>

            <form
                method="POST"
                action="{{ $editingBlock ? route('admin.plot-management.blocks.update', $editingBlock) : route('admin.plot-management.blocks.store') }}"
                class="p-5 space-y-5"
            >
                @csrf
                @if ($editingBlock)
                    @method('PUT')
                @endif

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="block-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project <span class="text-rose-600">*</span></label>
                        <select id="block-project" name="project_id" required class="form-control">
                            <option value="">Select Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((int) old('project_id', $editingBlock?->project_id) === $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="block-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Block Name <span class="text-rose-600">*</span></label>
                        <input
                            id="block-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $editingBlock?->name) }}"
                            placeholder="e.g. A, B, Sector-1"
                            required
                            class="form-control"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">
                        {{ $editingBlock ? 'Update Block' : 'Submit' }}
                    </button>
                    <a href="{{ route('admin.plot-management.blocks') }}" class="btn-danger">
                        Cancel
                    </a>
                </div>
            </form>
        </section>

        {{-- Block List --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">Block List ({{ $blocks->total() }})</h3>
                <a href="{{ route('admin.plot-management.plots.create') }}" class="btn-saffron btn-sm">Next: Add Plot →</a>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="block-list-table" caption="Project Blocks">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Project Name</th>
                            <th scope="col">Block Name</th>
                            <th scope="col">Plots</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($blocks as $index => $block)
                            <tr>
                                <th scope="row">{{ $blocks->firstItem() + $index }}</th>
                                <td data-label="Project Name" class="font-semibold text-[#001935]">{{ $block->project?->name ?? '—' }}</td>
                                <td data-label="Block Name">
                                    <span class="rounded-lg bg-[#fff7ed] border border-orange-200 px-2.5 py-0.5 text-xs font-bold text-[#c25500]">
                                        {{ $block->name }}
                                    </span>
                                </td>
                                <td data-label="Plots">{{ $block->plots_count }}</td>
                                <td data-label="Action">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.plot-management.blocks', ['edit' => $block->id]) }}" class="btn-secondary btn-sm">Edit</a>
                                        @if ((int) $block->plots_count === 0)
                                            <form method="POST" action="{{ route('admin.plot-management.blocks.destroy', $block) }}" onsubmit="return confirm('Delete this block?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                            </form>
                                        @else
                                            <span class="text-[11px] font-medium text-slate-400" title="Delete plots in this block first">Has Plots</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No blocks added yet. Select a project and add Block A, B, C above.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($blocks->hasPages())
                    <div class="pt-2">{{ $blocks->links() }}</div>
                @endif
            </div>
        </section>
    </div>
@endsection
