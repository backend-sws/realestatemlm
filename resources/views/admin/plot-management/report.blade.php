@extends('layouts.admin')

@section('title', 'Plot Report — Plot Management')
@section('page-title', 'Plot Management — Plot Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        @php
            $blocksByProject = $projects->mapWithKeys(fn ($p) => [
                $p->id => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            ]);
        @endphp

        {{-- Search Criteria --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Criteria</h2>
            </div>

            <form method="GET" action="{{ route('admin.plot-management.report') }}" class="p-5 space-y-4">
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <label for="report-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project :</label>
                        <select id="report-project" name="project_id" class="form-control">
                            <option value="">All Projects</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected($projectId === $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="report-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Block :</label>
                        <select id="report-block" name="project_block_id" class="form-control">
                            <option value="">All Blocks</option>
                        </select>
                    </div>

                    <div>
                        <label for="report-type" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot Type :</label>
                        <select id="report-type" name="property_type" class="form-control">
                            <option value="">All Types</option>
                            @foreach ($propertyTypes as $pType)
                                <option value="{{ $pType }}" @selected($propertyTypeFilter === $pType)>{{ $pType }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="report-plot-no" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot No :</label>
                        <input id="report-plot-no" type="text" name="plot_no" value="{{ $plotNo }}" placeholder="e.g. A-1 or 1" class="form-control">
                    </div>

                    <div>
                        <label for="report-status" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Status :</label>
                        <select id="report-status" name="status" class="form-control">
                            <option value="">All Status</option>
                            @foreach ($statuses as $st)
                                <option value="{{ $st->value }}" @selected($statusFilter === $st->value)>{{ $st->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.plot-management.report') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        {{-- Plot List --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">Plot List ({{ $plots->total() }})</h3>
                <a href="{{ route('admin.plot-management.plots.create') }}" class="btn-saffron btn-sm">+ Add Plot</a>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="plot-report-table" caption="Plot Inventory Report">
                    <thead>
                        <tr>
                            <th scope="col">S.No</th>
                            <th scope="col">Project Name</th>
                            <th scope="col">Block Name</th>
                            <th scope="col">Plot No</th>
                            <th scope="col">Type</th>
                            <th scope="col">Landarea</th>
                            <th scope="col">Front</th>
                            <th scope="col">Depth</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plots as $index => $plot)
                            @php
                                $badgeClass = match ($plot->status) {
                                    \App\Enums\PlotStatus::Available => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                                    \App\Enums\PlotStatus::Held => 'bg-amber-100 text-amber-800 border border-amber-200',
                                    \App\Enums\PlotStatus::SoldRegistered => 'bg-rose-100 text-rose-800 border border-rose-200',
                                    default => 'bg-sky-100 text-sky-900 border border-sky-200',
                                };
                                $statusLabel = $plot->status === \App\Enums\PlotStatus::Available ? 'Vacant' : $plot->status->label();
                            @endphp
                            <tr>
                                <th scope="row">{{ $plots->firstItem() + $index }}</th>
                                <td data-label="Project Name" class="font-medium text-[#001935]">{{ $plot->project?->name ?? '—' }}</td>
                                <td data-label="Block Name">{{ $plot->block?->name ?? $plot->block_sector ?? '—' }}</td>
                                <td data-label="Plot No" class="font-bold text-[#034F2F]">{{ $plot->plot_number }}</td>
                                <td data-label="Type" class="text-xs font-medium text-slate-700">{{ $plot->property_type ?: 'Residential Plot' }}</td>
                                <td data-label="Landarea">{{ number_format((float) $plot->area, 2) }}</td>
                                <td data-label="Front">{{ $plot->width_ft !== null ? number_format((float) $plot->width_ft, 0) : '—' }}</td>
                                <td data-label="Depth">{{ $plot->length_ft !== null ? number_format((float) $plot->length_ft, 0) : '—' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $badgeClass }}">
                                        {{ $statusLabel }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (auth()->user()->canAccess('module.plots.edit'))
                                            <button type="button" command="show-modal" commandfor="quick-edit-plot-{{ $plot->id }}" class="text-xs font-semibold text-[#EC7308] hover:underline cursor-pointer">
                                                Edit
                                            </button>
                                        @endif
                                        @if (auth()->user()->canAccess('module.plots.delete') && $plot->isDeletable())
                                            <form method="POST" action="{{ route('admin.plots.destroy', $plot) }}" onsubmit="return confirm('Delete plot {{ $plot->plot_number }} permanently?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                                                    Delete
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-slate-500 py-8">No plots matched your search criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($plots->hasPages())
                    <div class="pt-2">{{ $plots->links() }}</div>
                @endif
            </div>
        </section>
    </div>

    @foreach ($plots as $plot)
        <x-ui.modal :id="'quick-edit-plot-' . $plot->id" :title="'Edit Plot ' . $plot->plot_number">
            <form method="POST" action="{{ route('admin.plot-management.plots.quick-update', $plot) }}" class="space-y-4">
                @csrf
                @method('PUT')

                @php
                    $editRatePerSqft = (float) $plot->area > 0 ? round((float) $plot->base_price / (float) $plot->area, 2) : 0;
                    $propertyTypes = ['Residential Plot', 'Commercial Plot', 'Corner Plot', 'Semi-Commercial'];
                    $currentType = $plot->property_type ?: 'Residential Plot';
                @endphp
                <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-600 flex flex-wrap items-center justify-between gap-2">
                    <span>Project: <strong class="text-slate-900">{{ $plot->project?->name ?? '—' }}</strong></span>
                    <span>Block: <strong class="text-slate-900">{{ $plot->block?->name ?? $plot->block_sector ?? '—' }}</strong></span>
                    <span>Status: <strong class="text-[#034F2F]">{{ $plot->status === \App\Enums\PlotStatus::Available ? 'Vacant' : $plot->status->label() }}</strong></span>
                </div>

                <div class="grid gap-3 sm:grid-cols-2" data-plot-edit-group>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Number *</label>
                        <input type="text" name="plot_number" value="{{ $plot->plot_number }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Property Type *</label>
                        <select name="property_type" class="form-control">
                            @foreach ($propertyTypes as $type)
                                <option value="{{ $type }}" @selected($currentType === $type)>{{ $type }}</option>
                            @endforeach
                            @if (! in_array($currentType, $propertyTypes, true))
                                <option value="{{ $currentType }}" selected>{{ $currentType }}</option>
                            @endif
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Landarea (Sqft) *</label>
                        <input type="number" step="0.01" name="area" value="{{ $plot->area }}" data-edit-area required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Base Rate per Sq.Ft (₹)</label>
                        <input type="number" step="0.01" value="{{ $editRatePerSqft }}" data-edit-rate class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Base Price (₹) *</label>
                        <input type="number" step="0.01" name="base_price" value="{{ $plot->base_price }}" data-edit-price required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">PLC</label>
                        <select name="plc_charge_id" class="form-control">
                            <option value="">None</option>
                            @foreach ($plcs as $plc)
                                <option value="{{ $plc->id }}" @selected((int) $plot->plc_charge_id === $plc->id)>{{ $plc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Front (ft)</label>
                        <input type="number" step="0.01" name="width_ft" value="{{ $plot->width_ft }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Depth (ft)</label>
                        <input type="number" step="0.01" name="length_ft" value="{{ $plot->length_ft }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Commission Rate (%) <span class="text-slate-400 font-normal">(optional)</span></label>
                        <input type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ $plot->commission_rate }}" placeholder="Project / Associate %" class="form-control">
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="submit" class="btn-primary btn-sm">Save Plot</button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach

    <script>
        (function () {
            const blocksByProject = @json($blocksByProject);
            const projectSelect = document.getElementById('report-project');
            const blockSelect = document.getElementById('report-block');
            const selectedBlockId = "{{ $blockId }}";

            let currentBlockId = "{{ $blockId }}";

            function populateBlocks() {
                const pid = projectSelect.value;
                const blocks = pid ? (blocksByProject[pid] || []) : Object.values(blocksByProject).flat();
                blockSelect.innerHTML = '<option value="">All Blocks</option>';
                blocks.forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (String(b.id) === String(currentBlockId)) {
                        opt.selected = true;
                    }
                    blockSelect.appendChild(opt);
                });
            }

            projectSelect.addEventListener('change', function () {
                currentBlockId = '';
                populateBlocks();
            });
            populateBlocks();

            document.querySelectorAll('[data-plot-edit-group]').forEach(function (group) {
                const areaInput = group.querySelector('[data-edit-area]');
                const rateInput = group.querySelector('[data-edit-rate]');
                const priceInput = group.querySelector('[data-edit-price]');

                if (!areaInput || !rateInput || !priceInput) {
                    return;
                }

                rateInput.addEventListener('input', function () {
                    const area = parseFloat(areaInput.value || '0');
                    const rate = parseFloat(rateInput.value || '0');
                    if (area > 0 && rate >= 0) {
                        priceInput.value = (area * rate).toFixed(2);
                    }
                });

                areaInput.addEventListener('input', function () {
                    const area = parseFloat(areaInput.value || '0');
                    const rate = parseFloat(rateInput.value || '0');
                    if (area > 0 && rate >= 0) {
                        priceInput.value = (area * rate).toFixed(2);
                    }
                });

                priceInput.addEventListener('input', function () {
                    const area = parseFloat(areaInput.value || '0');
                    const price = parseFloat(priceInput.value || '0');
                    if (area > 0 && price >= 0) {
                        rateInput.value = (price / area).toFixed(2);
                    }
                });
            });
        })();
    </script>
@endsection
