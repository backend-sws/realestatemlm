@extends('layouts.admin')

@section('title', 'Add Project — Plot Management')
@section('page-title', 'Plot Management — Add Project')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        {{-- Add / Edit Project Form --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">
                        {{ $editingProject ? 'Edit Project: ' . $editingProject->name : 'Add Project' }}
                    </h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Create or update a township / plotting project and upload its layout image</p>
                </div>
                @if ($editingProject)
                    <a href="{{ route('admin.plot-management.projects') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                        + New Project
                    </a>
                @endif
            </div>

            <form
                method="POST"
                enctype="multipart/form-data"
                action="{{ $editingProject ? route('admin.plot-management.projects.update', $editingProject) : route('admin.plot-management.projects.store') }}"
                class="p-5 space-y-5"
            >
                @csrf
                @if ($editingProject)
                    @method('PUT')
                @endif

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="project-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Project Name <span class="text-rose-600">*</span></label>
                        <input
                            id="project-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $editingProject?->name) }}"
                            placeholder="e.g. Green Valley Enclave"
                            required
                            class="form-control"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-location" class="block text-xs font-semibold text-slate-700 mb-1.5">Location <span class="text-rose-600">*</span></label>
                        <input
                            id="project-location"
                            type="text"
                            name="location"
                            value="{{ old('location', $editingProject?->location) }}"
                            placeholder="e.g. Sitapur Road, Ring Road Sector"
                            required
                            class="form-control"
                        >
                        @error('location')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-city" class="block text-xs font-semibold text-slate-700 mb-1.5">City</label>
                        <input
                            id="project-city"
                            type="text"
                            name="city"
                            value="{{ old('city', $editingProject?->city) }}"
                            placeholder="e.g. Lucknow, Jaipur, Indore"
                            class="form-control"
                        >
                        @error('city')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    @php
                        $indiaStates = config('india_locations.states', []);
                        $selectedState = old('state', $editingProject?->state ?? '');
                        $selectedDistrict = old('district', $editingProject?->district ?? '');
                    @endphp
                    <div>
                        <label for="project-state" class="block text-xs font-semibold text-slate-700 mb-1.5">State</label>
                        <select id="project-state" name="state" class="form-control" data-searchable="true">
                            <option value="">Select State</option>
                            @foreach (array_keys($indiaStates) as $stateName)
                                <option value="{{ $stateName }}" @selected($selectedState === $stateName)>{{ $stateName }}</option>
                            @endforeach
                        </select>
                        @error('state')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-district" class="block text-xs font-semibold text-slate-700 mb-1.5">District</label>
                        <select id="project-district" name="district" class="form-control" data-searchable="true">
                            <option value="">Select District</option>
                        </select>
                        @error('district')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-commission-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Project Commission Rate (%) <span class="text-slate-400 font-normal">(Optional)</span></label>
                        <input
                            id="project-commission-rate"
                            type="number"
                            step="0.01"
                            min="0"
                            max="100"
                            name="commission_rate"
                            value="{{ old('commission_rate', $editingProject?->commission_rate) }}"
                            placeholder="Blank = use Plot or Associate rate"
                            class="form-control"
                        >
                        @error('commission_rate')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="project-layout-image" class="block text-xs font-semibold text-slate-700 mb-1.5">Upload Layout Image</label>
                        <input
                            id="project-layout-image"
                            type="file"
                            name="layout_image"
                            accept="image/*"
                            class="form-control"
                        >
                        @error('layout_image')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">
                        {{ $editingProject ? 'Update Project' : 'Submit' }}
                    </button>
                    <a href="{{ route('admin.plot-management.projects') }}" class="btn-danger">
                        Cancel
                    </a>
                </div>
            </form>
        </section>

        {{-- Project List --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">Project List ({{ $projects->total() }})</h3>
                <a href="{{ route('admin.plot-management.blocks') }}" class="btn-saffron btn-sm">Next: Add Block →</a>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="plot-mgmt-projects-table" caption="Projects Directory">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Project Name</th>
                            <th scope="col">Location</th>
                            <th scope="col">City / State / District</th>
                            <th scope="col">Comm. %</th>
                            <th scope="col">Blocks / Plots</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projects as $index => $project)
                            <tr>
                                <th scope="row">{{ $projects->firstItem() + $index }}</th>
                                <td data-label="Project Name" class="font-semibold text-[#001935]">
                                    {{ $project->name }}
                                    <span class="block text-[11px] font-normal text-slate-500">{{ $project->project_code }}</span>
                                </td>
                                <td data-label="Location">{{ $project->location }}</td>
                                <td data-label="City / State / District">
                                    <div>{{ $project->city ?: '—' }}</div>
                                    @if ($project->state || $project->district)
                                        <div class="text-[11px] text-slate-500">{{ collect([$project->district, $project->state])->filter()->implode(', ') }}</div>
                                    @endif
                                </td>
                                <td data-label="Comm. %">
                                    @if ($project->commission_rate !== null)
                                        <span class="rounded-full bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-xs font-semibold text-indigo-800">{{ number_format((float) $project->commission_rate, 2) }}%</span>
                                    @else
                                        <span class="text-xs text-slate-400">Default</span>
                                    @endif
                                </td>
                                <td data-label="Blocks / Plots">
                                    <span class="rounded-full bg-[#eaf7f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#034F2F]">
                                        {{ $project->blocks_count }} Blocks &middot; {{ $project->plots_count }} Plots
                                    </span>
                                </td>
                                <td data-label="Action">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.plot-management.projects', ['edit' => $project->id]) }}" class="btn-secondary btn-sm">Edit</a>
                                        <a href="{{ route('admin.plot-management.availability', ['project_id' => $project->id]) }}" class="btn-primary btn-sm">Availability →</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-8">No projects found. Add your first project above.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($projects->hasPages())
                    <div class="pt-2">{{ $projects->links() }}</div>
                @endif
            </div>
        </section>
    </div>

    <script>
        (function () {
            const stateMap = @json($indiaStates);
            const stateSelect = document.getElementById('project-state');
            const districtSelect = document.getElementById('project-district');
            const initialDistrict = @json($selectedDistrict);

            function populateDistricts(preserveDistrict) {
                const st = stateSelect.value;
                const districts = stateMap[st] || [];
                districtSelect.innerHTML = '<option value="">Select District</option>';
                districts.forEach((d) => {
                    const opt = document.createElement('option');
                    opt.value = d;
                    opt.textContent = d;
                    if (preserveDistrict && preserveDistrict === d) {
                        opt.selected = true;
                    }
                    districtSelect.appendChild(opt);
                });
                districtSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }

            stateSelect.addEventListener('change', function () {
                populateDistricts('');
            });

            populateDistricts(initialDistrict);
        })();
    </script>
@endsection
