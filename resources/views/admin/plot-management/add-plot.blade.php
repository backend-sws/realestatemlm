@extends('layouts.admin')

@section('title', 'Add Plot — Plot Management')
@section('page-title', 'Plot Management — Add Plot')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        @php
            $blocksByProject = $projects->mapWithKeys(fn ($p) => [
                $p->id => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Add Plot (Single or Bulk Range)</h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Generate plots 1 to N inside any Project &amp; Block with dimensions, facing, and PLC</p>
                </div>
                <a href="{{ route('admin.plot-management.report') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                    View Plot Report →
                </a>
            </div>

            <form method="POST" action="{{ route('admin.plot-management.plots.store') }}" class="p-5 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="add-plot-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project <span class="text-rose-600">*</span></label>
                        <select id="add-plot-project" name="project_id" required class="form-control">
                            <option value="">Select Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>
                                    {{ $project->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('project_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-plot-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Block Name <span class="text-rose-600">*</span></label>
                        <select id="add-plot-block" name="project_block_id" required class="form-control">
                            <option value="">Select Block</option>
                        </select>
                        @error('project_block_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-plot-type" class="block text-xs font-semibold text-slate-700 mb-1.5">Property Type <span class="text-rose-600">*</span></label>
                        <select id="add-plot-type" name="property_type" required class="form-control">
                            <option value="">Select Type</option>
                            @foreach ($propertyTypes as $type)
                                <option value="{{ $type }}" @selected(old('property_type', 'Residential Plot') === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add-plot-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Base Rate per Sq.Ft (₹)</label>
                        <input id="add-plot-rate" type="number" step="0.01" min="0" name="rate_per_sqft" value="{{ old('rate_per_sqft', '1200') }}" placeholder="e.g. 1200" class="form-control">
                    </div>

                    <div>
                        <label for="plot-no-from" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot No From : <span class="text-rose-600">*</span></label>
                        <input id="plot-no-from" type="number" min="1" name="plot_no_from" value="{{ old('plot_no_from', '1') }}" required class="form-control">
                        @error('plot_no_from')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="plot-no-to" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot No To : <span class="text-slate-400 font-normal">(leave same for single plot)</span></label>
                        <input id="plot-no-to" type="number" min="1" name="plot_no_to" value="{{ old('plot_no_to', '10') }}" class="form-control">
                        @error('plot_no_to')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="land-area" class="block text-xs font-semibold text-slate-700 mb-1.5">Landarea (Sqft) : <span class="text-rose-600">*</span></label>
                        <input id="land-area" type="number" step="0.01" min="50" name="area" value="{{ old('area', '1500') }}" required class="form-control">
                        @error('area')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="plot-facing" class="block text-xs font-semibold text-slate-700 mb-1.5">Facing : <span class="text-rose-600">*</span></label>
                        <select id="plot-facing" name="facing" required class="form-control">
                            @foreach ($facings as $facing)
                                <option value="{{ $facing }}" @selected(old('facing', 'East') === $facing)>{{ $facing }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="plot-front" class="block text-xs font-semibold text-slate-700 mb-1.5">Front (ft) :</label>
                        <input id="plot-front" type="number" step="0.01" min="1" name="width_ft" value="{{ old('width_ft', '30') }}" class="form-control">
                    </div>

                    <div>
                        <label for="plot-depth" class="block text-xs font-semibold text-slate-700 mb-1.5">Depth (ft) :</label>
                        <input id="plot-depth" type="number" step="0.01" min="1" name="length_ft" value="{{ old('length_ft', '50') }}" class="form-control">
                    </div>

                    <div>
                        <label for="plot-plc" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC :</label>
                        <select id="plot-plc" name="plc_charge_id" class="form-control">
                            <option value="">Select PLC (Optional)</option>
                            @foreach ($plcs as $plc)
                                <option value="{{ $plc->id }}" @selected((int) old('plc_charge_id') === $plc->id)>
                                    {{ $plc->name }} ({{ number_format((float) $plc->amount, 2) }}{{ $plc->charge_type === 'PER_SQFT' ? '/sqft' : '%' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="plot-suffix" class="block text-xs font-semibold text-slate-700 mb-1.5">Suffix : <span class="text-slate-400 font-normal">(optional, e.g. A)</span></label>
                        <input id="plot-suffix" type="text" name="suffix" value="{{ old('suffix') }}" placeholder="Optional suffix" class="form-control">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.plot-management.plots.create') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const blocksByProject = @json($blocksByProject);
            const projectSelect = document.getElementById('add-plot-project');
            const blockSelect = document.getElementById('add-plot-block');
            const oldBlockId = "{{ old('project_block_id') }}";

            function populateBlocks() {
                const pid = projectSelect.value;
                const blocks = blocksByProject[pid] || [];
                blockSelect.innerHTML = '<option value="">Select Block</option>';
                blocks.forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (String(b.id) === String(oldBlockId)) {
                        opt.selected = true;
                    }
                    blockSelect.appendChild(opt);
                });
            }

            projectSelect.addEventListener('change', populateBlocks);
            populateBlocks();
        })();
    </script>
@endsection
