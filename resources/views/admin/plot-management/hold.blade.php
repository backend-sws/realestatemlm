@extends('layouts.admin')

@section('title', 'Plot Hold — Plot Management')
@section('page-title', 'Plot Management — Plot Hold')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        @php
            $projectData = $projects->mapWithKeys(fn ($p) => [
                $p->id => [
                    'blocks' => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
                    'plots' => $p->plots->map(fn ($pl) => [
                        'id' => $pl->id,
                        'block_id' => $pl->project_block_id,
                        'label' => $pl->plot_number . ' (' . number_format((float) $pl->area, 0) . ' sqft)',
                    ])->values(),
                ],
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Customer Detail — Hold Plot</h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Temporarily reserve an available plot for a prospective customer</p>
                </div>
                <a href="{{ route('admin.plot-management.hold-report') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                    Plot Hold Report →
                </a>
            </div>

            <form method="POST" action="{{ route('admin.plot-management.hold.store') }}" class="p-5 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="hold-request-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Request Date <span class="text-rose-600">*</span></label>
                        <input id="hold-request-date" type="date" name="request_date" value="{{ old('request_date', now()->toDateString()) }}" required class="form-control">
                        @error('request_date')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="hold-customer-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Name <span class="text-rose-600">*</span></label>
                        <input id="hold-customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" placeholder="Customer full name" required class="form-control">
                        @error('customer_name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="hold-father-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Father / Husband Name</label>
                        <input id="hold-father-name" type="text" name="father_husband_name" value="{{ old('father_husband_name') }}" class="form-control">
                    </div>

                    <div>
                        <label for="hold-gender" class="block text-xs font-semibold text-slate-700 mb-1.5">Gender</label>
                        <select id="hold-gender" name="gender" class="form-control">
                            <option value="">Select</option>
                            @foreach (['Male', 'Female', 'Other'] as $g)
                                <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="hold-address" class="block text-xs font-semibold text-slate-700 mb-1.5">Address</label>
                        <textarea id="hold-address" name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label for="hold-state" class="block text-xs font-semibold text-slate-700 mb-1.5">State</label>
                        <input id="hold-state" type="text" name="state" value="{{ old('state') }}" placeholder="e.g. Uttar Pradesh, Rajasthan" class="form-control">
                    </div>

                    <div>
                        <label for="hold-city" class="block text-xs font-semibold text-slate-700 mb-1.5">City</label>
                        <input id="hold-city" type="text" name="city" value="{{ old('city') }}" placeholder="e.g. Lucknow" class="form-control">
                    </div>

                    <div>
                        <label for="hold-pin" class="block text-xs font-semibold text-slate-700 mb-1.5">Pin</label>
                        <input id="hold-pin" type="text" name="pin" value="{{ old('pin') }}" placeholder="e.g. 226001" class="form-control">
                    </div>

                    <div>
                        <label for="hold-mobile" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile <span class="text-rose-600">*</span></label>
                        <input id="hold-mobile" type="text" name="mobile" value="{{ old('mobile') }}" placeholder="+91 9876543210" required class="form-control">
                        @error('mobile')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="hold-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project : <span class="text-rose-600">*</span></label>
                        <select id="hold-project" name="project_id" required class="form-control">
                            <option value="">Select Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="hold-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Block :</label>
                        <select id="hold-block" name="project_block_id" class="form-control">
                            <option value="">Select Block</option>
                        </select>
                    </div>

                    <div>
                        <label for="hold-plot" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Plot : <span class="text-rose-600">*</span></label>
                        <select id="hold-plot" name="plot_id" required class="form-control">
                            <option value="">Select Plot</option>
                        </select>
                        @error('plot_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.plot-management.hold') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const projectData = @json($projectData);
            const projectSelect = document.getElementById('hold-project');
            const blockSelect = document.getElementById('hold-block');
            const plotSelect = document.getElementById('hold-plot');
            const oldBlockId = "{{ old('project_block_id') }}";
            const oldPlotId = "{{ old('plot_id') }}";

            function populatePlots() {
                const pid = projectSelect.value;
                const bid = blockSelect.value;
                const entry = projectData[pid] || { blocks: [], plots: [] };
                plotSelect.innerHTML = '<option value="">Select Plot</option>';
                entry.plots
                    .filter(function (pl) {
                        return !bid || String(pl.block_id) === String(bid);
                    })
                    .forEach(function (pl) {
                        const opt = document.createElement('option');
                        opt.value = pl.id;
                        opt.textContent = pl.label;
                        if (String(pl.id) === String(oldPlotId)) {
                            opt.selected = true;
                        }
                        plotSelect.appendChild(opt);
                    });
            }

            function populateBlocks() {
                const pid = projectSelect.value;
                const entry = projectData[pid] || { blocks: [], plots: [] };
                blockSelect.innerHTML = '<option value="">All Blocks</option>';
                entry.blocks.forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (String(b.id) === String(oldBlockId)) {
                        opt.selected = true;
                    }
                    blockSelect.appendChild(opt);
                });
                populatePlots();
            }

            projectSelect.addEventListener('change', populateBlocks);
            blockSelect.addEventListener('change', populatePlots);
            populateBlocks();
        })();
    </script>
@endsection
