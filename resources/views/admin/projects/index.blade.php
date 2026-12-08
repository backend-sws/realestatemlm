@extends('layouts.admin')

@section('title', 'Projects & RERA — ' . config('app.name'))
@section('page-title', 'Projects & Plot Inventory')
@section('page-subtitle', 'Manage real estate projects, configurable RERA fields, and visual plot layouts')

@section('content')
    <div class="space-y-5 w-full">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <search class="w-full sm:flex-1 sm:min-w-[240px]">
                <form method="GET" action="{{ route('admin.projects.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Search Code / Name / RERA</label>
                        <input type="search" name="search" value="{{ $search }}" placeholder="PRJ-101, Green Valley..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Project Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach (['ACTIVE', 'UPCOMING', 'COMPLETED', 'INACTIVE'] as $st)
                                <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">RERA Status</label>
                        <select name="rera_status" class="form-control">
                            <option value="">All RERA States</option>
                            @foreach (['PENDING_REVIEW', 'REGISTERED', 'EXEMPT_VERIFIED'] as $rst)
                                <option value="{{ $rst }}" @selected($reraFilter === $rst)>{{ $rst }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.projects.index') }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                <button type="button" command="show-modal" commandfor="create-project-modal" class="btn-primary shrink-0">
                    + New Project
                </button>
            @endif
        </div>

        <section class="space-y-4">
            <x-ui.table id="projects-table" :caption="'Projects & Plot Counts (' . $projects->total() . ' total)'">
                <thead>
                    <tr>
                        <th scope="col">Code</th>
                        <th scope="col">Project Name</th>
                        <th scope="col">Location</th>
                        <th scope="col">RERA & Status</th>
                        <th scope="col">Plots (Avail / Total)</th>
                        <th scope="col">Landing</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projects as $project)
                        <tr>
                            <th scope="row">{{ $project->project_code }}</th>
                            <td data-label="Project Name">
                                <div class="font-semibold text-slate-900">{{ $project->name }}</div>
                                @if ($project->promoter_name)
                                    <div class="text-xs text-slate-500">{{ $project->promoter_name }}</div>
                                @endif
                            </td>
                            <td data-label="Location">{{ $project->location }}</td>
                            <td data-label="RERA & Status">
                                <div class="flex flex-wrap gap-1.5 items-center">
                                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-800">{{ $project->status }}</span>
                                    <span class="rounded-full {{ $project->rera_status === 'REGISTERED' ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }} px-2.5 py-0.5 text-[11px] font-semibold">
                                        {{ $project->rera_number ?: $project->rera_status }}
                                    </span>
                                </div>
                            </td>
                            <td data-label="Plots">{{ $project->available_plots_count }} / {{ $project->plots_count }}</td>
                            <td data-label="Landing">
                                @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                                    <form method="POST" action="{{ route('admin.projects.toggle-featured', $project) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-secondary btn-sm">
                                            {{ $project->is_featured_on_landing ? 'Featured' : 'Hidden' }}
                                        </button>
                                    </form>
                                @else
                                    {{ $project->is_featured_on_landing ? 'Featured' : 'Hidden' }}
                                @endif
                            </td>
                            <td data-label="Actions">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                                        <button type="button" command="show-modal" commandfor="edit-project-{{ $project->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                    @endif
                                    <a href="{{ route('admin.projects.show', $project) }}" class="btn-primary btn-sm">
                                        Visual Layout & Plots →
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-slate-500 py-8">No projects matched your filters. Click <strong>+ New Project</strong> to create one.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            @if ($projects->hasPages())
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                    {{ $projects->links() }}
                </div>
            @endif
        </section>

        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
            <x-ui.modal id="create-project-modal" title="Create New Project">
                <form method="POST" action="{{ route('admin.projects.store') }}" enctype="multipart/form-data" class="space-y-4" data-validate>
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Project Code *</label>
                            <input name="project_code" type="text" required placeholder="PRJ-101" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Project Name *</label>
                            <input name="name" type="text" required placeholder="Green Valley Enclave" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Location *</label>
                            <input name="location" type="text" required placeholder="East Bypass Corridor" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Promoter / Owner</label>
                            <input name="promoter_name" type="text" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">RERA Number</label>
                            <input name="rera_number" type="text" placeholder="BRERAP..." class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">RERA Status *</label>
                            <select name="rera_status" class="form-control" required>
                                <option value="PENDING_REVIEW">PENDING_REVIEW</option>
                                <option value="REGISTERED">REGISTERED</option>
                                <option value="EXEMPT_VERIFIED">EXEMPT_VERIFIED</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                            <select name="status" class="form-control" required>
                                <option value="ACTIVE">ACTIVE</option>
                                <option value="UPCOMING">UPCOMING</option>
                                <option value="COMPLETED">COMPLETED</option>
                                <option value="INACTIVE">INACTIVE</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Short Description (Shown on Website)</label>
                            <textarea name="description" rows="2" placeholder="Wide paved roads, green park & clear title plots..." class="form-control"></textarea>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Project Cover Photo (Optional)</label>
                            <input name="cover_image_file" type="file" accept="image/*" class="form-control text-xs">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="is_featured_on_landing" value="1" class="h-4 w-4 accent-emerald-800">
                        <span>Feature on Landing Page</span>
                    </label>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">+ Create Project</button>
                    </div>
                </form>
            </x-ui.modal>

            @foreach ($projects as $project)
                <x-ui.modal id="edit-project-{{ $project->id }}" :title="'Edit Project — ' . $project->project_code">
                    <form method="POST" action="{{ route('admin.projects.update', $project) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Project Name *</label>
                                <input type="text" name="name" value="{{ $project->name }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Location *</label>
                                <input type="text" name="location" value="{{ $project->location }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Promoter / Owner</label>
                                <input type="text" name="promoter_name" value="{{ $project->promoter_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">RERA Number</label>
                                <input type="text" name="rera_number" value="{{ $project->rera_number }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">RERA Status *</label>
                                <select name="rera_status" class="form-control" required>
                                    @foreach (['PENDING_REVIEW', 'REGISTERED', 'EXEMPT_VERIFIED'] as $rst)
                                        <option value="{{ $rst }}" @selected($project->rera_status === $rst)>{{ $rst }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Project Status *</label>
                                <select name="status" class="form-control" required>
                                    @foreach (['ACTIVE', 'UPCOMING', 'COMPLETED', 'INACTIVE'] as $st)
                                        <option value="{{ $st }}" @selected($project->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Short Description (Shown on Website)</label>
                                <textarea name="description" rows="2" class="form-control">{{ $project->description }}</textarea>
                            </div>
                            <div class="sm:col-span-2 rounded-lg border border-slate-200 bg-slate-50 p-3 space-y-2">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-semibold text-slate-700">Project Cover Photo</span>
                                    @if ($project->cover_image_path)
                                        <img src="{{ asset($project->cover_image_path) }}" alt="{{ $project->name }}" class="h-12 w-20 rounded object-cover border border-slate-200">
                                    @endif
                                </div>
                                <input name="cover_image_file" type="file" accept="image/*" class="form-control bg-white text-xs">
                            </div>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="is_featured_on_landing" value="1" @checked($project->is_featured_on_landing) class="h-4 w-4 accent-emerald-800">
                            <span>Feature this project on public landing page</span>
                        </label>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
        @endif
    </div>
@endsection
