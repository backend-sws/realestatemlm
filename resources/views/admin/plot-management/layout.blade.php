@extends('layouts.admin')

@section('title', 'Add Project Layout — Plot Management')
@section('page-title', 'Plot Management — Add Project Layout')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        {{-- Upload Layout Image Form --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Add / Update Project Layout</h2>
                <p class="text-[11px] text-emerald-100 mt-0.5">Upload master site plan / township layout image for any project</p>
            </div>

            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.plot-management.layout.store') }}" class="p-5 space-y-4">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="layout-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project <span class="text-rose-600">*</span></label>
                        <select id="layout-project" name="project_id" required class="form-control">
                            <option value="">Select Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}">{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="layout-file" class="block text-xs font-semibold text-slate-700 mb-1.5">Layout Image <span class="text-rose-600">*</span></label>
                        <input id="layout-file" type="file" name="layout_image" accept="image/*" required class="form-control">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Upload Layout</button>
                    <a href="{{ route('admin.plot-management.availability') }}" class="btn-saffron">View Plot Availability →</a>
                </div>
            </form>
        </section>

        {{-- Project Layout Previews --}}
        <section class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($projects as $project)
                <article class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden flex flex-col">
                    <div class="aspect-[16/10] bg-[#eaf7f0] overflow-hidden relative">
                        @if ($project->cover_image_path)
                            <img src="{{ str_starts_with($project->cover_image_path, 'cms-asset/') ? route('cms.asset', ['filename' => basename($project->cover_image_path)]) : asset($project->cover_image_path) }}" alt="{{ $project->name }} Layout" class="w-full h-full object-cover">
                        @else
                            <div class="w-full h-full flex items-center justify-center text-xs font-semibold text-emerald-800/70">
                                No Layout Image Uploaded
                            </div>
                        @endif
                        <span class="absolute top-2.5 left-2.5 rounded-full bg-[#034F2F]/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white">
                            {{ $project->project_code }}
                        </span>
                    </div>
                    <div class="p-4 flex-1 flex flex-col justify-between gap-3">
                        <div>
                            <h3 class="font-display font-bold text-sm text-[#001935]">{{ $project->name }}</h3>
                            <p class="text-xs text-slate-600 mt-0.5">{{ $project->location }} {{ $project->city ? '• ' . $project->city : '' }}</p>
                            <p class="text-[11px] font-semibold text-[#034F2F] mt-1">{{ $project->blocks_count }} Blocks &middot; {{ $project->plots_count }} Plots</p>
                        </div>
                        <div class="flex items-center gap-2 pt-2 border-t border-slate-100">
                            <a href="{{ route('admin.plot-management.availability', ['project_id' => $project->id]) }}" class="btn-primary btn-sm flex-1">Plot Availability</a>
                            <a href="{{ route('admin.projects.show', $project) }}" class="btn-secondary btn-sm">CAD Map →</a>
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    </div>
@endsection
