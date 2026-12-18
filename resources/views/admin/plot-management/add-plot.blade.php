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

            $initialRanges = old('ranges', [
                [
                    'property_type' => 'Residential Plot',
                    'rate_per_sqft' => '1200',
                    'plot_no_from' => '1',
                    'plot_no_to' => '10',
                    'area' => '1500',
                    'width_ft' => '30',
                    'length_ft' => '50',
                    'plc_charge_id' => '',
                    'commission_rate' => '',
                    'suffix' => '',
                ],
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Add Plot (Single, Bulk Range, or Mixed Types)</h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Add Commercial, Residential, or Corner plot ranges together in the same Project &amp; Block with separate rates and PLCs.</p>
                </div>
                <a href="{{ route('admin.plot-management.report') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                    View Plot Report →
                </a>
            </div>

            <form method="POST" action="{{ route('admin.plot-management.plots.store') }}" class="p-5 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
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
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-bold text-[#001935]">Plot Ranges</h3>
                        <p class="text-xs text-slate-500">Define one or more plot number ranges (e.g., 1–10 Commercial with Main Road PLC, 11–50 Residential).</p>
                    </div>
                    <button type="button" id="add-range-row-btn" class="btn-secondary btn-sm">
                        + Add Another Range
                    </button>
                </div>

                <div id="plot-ranges-container" class="space-y-4">
                    @foreach ($initialRanges as $idx => $range)
                        <div class="plot-range-card rounded-xl border border-emerald-200/80 bg-white p-4 shadow-2xs space-y-4" data-range-index="{{ $idx }}">
                            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                                <span class="range-title text-xs font-bold uppercase tracking-wide text-[#034F2F]">Range #{{ $idx + 1 }}</span>
                                <button type="button" class="remove-range-btn text-xs font-semibold text-rose-600 hover:underline cursor-pointer {{ count($initialRanges) <= 1 ? 'hidden' : '' }}">
                                    Remove
                                </button>
                            </div>

                            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Property Type <span class="text-rose-600">*</span></label>
                                    <select name="ranges[{{ $idx }}][property_type]" required class="form-control range-type">
                                        @foreach ($propertyTypes as $type)
                                            <option value="{{ $type }}" @selected(($range['property_type'] ?? 'Residential Plot') === $type)>{{ $type }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Base Rate per Sq.Ft (₹) <span class="text-rose-600">*</span></label>
                                    <input type="number" step="0.01" min="0" name="ranges[{{ $idx }}][rate_per_sqft]" value="{{ $range['rate_per_sqft'] ?? '1200' }}" required class="form-control range-rate">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">PLC (Optional)</label>
                                    <select name="ranges[{{ $idx }}][plc_charge_id]" class="form-control range-plc">
                                        <option value="">None / Select PLC</option>
                                        @foreach ($plcs as $plc)
                                            <option value="{{ $plc->id }}" @selected((string) ($range['plc_charge_id'] ?? '') === (string) $plc->id)>
                                                {{ $plc->name }} ({{ number_format((float) $plc->amount, 2) }}{{ $plc->charge_type === 'PER_SQFT' ? '/sqft' : '%' }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plot No From <span class="text-rose-600">*</span></label>
                                    <input type="number" min="1" name="ranges[{{ $idx }}][plot_no_from]" value="{{ $range['plot_no_from'] ?? '1' }}" required class="form-control range-from">
                                    @error("ranges.{$idx}.plot_no_from")
                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plot No To <span class="text-slate-400 font-normal">(blank = single)</span></label>
                                    <input type="number" min="1" name="ranges[{{ $idx }}][plot_no_to]" value="{{ $range['plot_no_to'] ?? '' }}" class="form-control range-to">
                                    @error("ranges.{$idx}.plot_no_to")
                                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Suffix <span class="text-slate-400 font-normal">(optional, e.g. C)</span></label>
                                    <input type="text" name="ranges[{{ $idx }}][suffix]" value="{{ $range['suffix'] ?? '' }}" placeholder="Optional suffix" class="form-control range-suffix">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Landarea (Sqft) <span class="text-rose-600">*</span></label>
                                    <input type="number" step="0.01" min="50" name="ranges[{{ $idx }}][area]" value="{{ $range['area'] ?? '1500' }}" required class="form-control range-area">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Front (ft)</label>
                                    <input type="number" step="0.01" min="1" name="ranges[{{ $idx }}][width_ft]" value="{{ $range['width_ft'] ?? '30' }}" class="form-control range-front">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Depth (ft)</label>
                                    <input type="number" step="0.01" min="1" name="ranges[{{ $idx }}][length_ft]" value="{{ $range['length_ft'] ?? '50' }}" class="form-control range-depth">
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Commission Rate (%) <span class="text-slate-400 font-normal">(optional)</span></label>
                                    <input type="number" step="0.01" min="0" max="100" name="ranges[{{ $idx }}][commission_rate]" value="{{ $range['commission_rate'] ?? '' }}" placeholder="Blank = Project / Associate %" class="form-control range-comm-rate">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div id="batch-summary-bar" class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-4 py-2.5 text-xs font-semibold text-emerald-950">
                    Batch Summary: Calculating...
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Generate Plots</button>
                    <a href="{{ route('admin.plot-management.plots.create') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <template id="plot-range-template">
        <div class="plot-range-card rounded-xl border border-emerald-200/80 bg-white p-4 shadow-2xs space-y-4" data-range-index="__INDEX__">
            <div class="flex items-center justify-between gap-2 border-b border-slate-100 pb-2.5">
                <span class="range-title text-xs font-bold uppercase tracking-wide text-[#034F2F]">Range #__NUM__</span>
                <button type="button" class="remove-range-btn text-xs font-semibold text-rose-600 hover:underline cursor-pointer">
                    Remove
                </button>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Property Type <span class="text-rose-600">*</span></label>
                    <select name="ranges[__INDEX__][property_type]" required class="form-control range-type">
                        @foreach ($propertyTypes as $type)
                            <option value="{{ $type }}">{{ $type }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Base Rate per Sq.Ft (₹) <span class="text-rose-600">*</span></label>
                    <input type="number" step="0.01" min="0" name="ranges[__INDEX__][rate_per_sqft]" value="1200" required class="form-control range-rate">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">PLC (Optional)</label>
                    <select name="ranges[__INDEX__][plc_charge_id]" class="form-control range-plc">
                        <option value="">None / Select PLC</option>
                        @foreach ($plcs as $plc)
                            <option value="{{ $plc->id }}">
                                {{ $plc->name }} ({{ number_format((float) $plc->amount, 2) }}{{ $plc->charge_type === 'PER_SQFT' ? '/sqft' : '%' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plot No From <span class="text-rose-600">*</span></label>
                    <input type="number" min="1" name="ranges[__INDEX__][plot_no_from]" value="__NEXT_FROM__" required class="form-control range-from">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Plot No To <span class="text-slate-400 font-normal">(blank = single)</span></label>
                    <input type="number" min="1" name="ranges[__INDEX__][plot_no_to]" value="__NEXT_TO__" class="form-control range-to">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Suffix <span class="text-slate-400 font-normal">(optional, e.g. C)</span></label>
                    <input type="text" name="ranges[__INDEX__][suffix]" value="" placeholder="Optional suffix" class="form-control range-suffix">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Landarea (Sqft) <span class="text-rose-600">*</span></label>
                    <input type="number" step="0.01" min="50" name="ranges[__INDEX__][area]" value="1500" required class="form-control range-area">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Front (ft)</label>
                    <input type="number" step="0.01" min="1" name="ranges[__INDEX__][width_ft]" value="30" class="form-control range-front">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Depth (ft)</label>
                    <input type="number" step="0.01" min="1" name="ranges[__INDEX__][length_ft]" value="50" class="form-control range-depth">
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Commission Rate (%) <span class="text-slate-400 font-normal">(optional)</span></label>
                    <input type="number" step="0.01" min="0" max="100" name="ranges[__INDEX__][commission_rate]" value="" placeholder="Blank = Project / Associate %" class="form-control range-comm-rate">
                </div>
            </div>
        </div>
    </template>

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

            const container = document.getElementById('plot-ranges-container');
            const addBtn = document.getElementById('add-range-row-btn');
            const template = document.getElementById('plot-range-template');
            const summaryBar = document.getElementById('batch-summary-bar');

            function updateSummaryAndLabels() {
                const cards = Array.from(container.querySelectorAll('.plot-range-card'));
                let totalPlots = 0;
                const breakdown = [];

                cards.forEach(function (card, index) {
                    const title = card.querySelector('.range-title');
                    if (title) {
                        title.textContent = 'Range #' + (index + 1);
                    }
                    const removeBtn = card.querySelector('.remove-range-btn');
                    if (removeBtn) {
                        removeBtn.classList.toggle('hidden', cards.length <= 1);
                    }

                    const fromVal = parseInt(card.querySelector('.range-from')?.value || '0', 10);
                    const toRaw = card.querySelector('.range-to')?.value || '';
                    const toVal = toRaw === '' ? fromVal : parseInt(toRaw, 10);
                    const typeVal = card.querySelector('.range-type')?.value || 'Plot';

                    if (fromVal > 0 && toVal >= fromVal) {
                        const count = toVal - fromVal + 1;
                        totalPlots += count;
                        breakdown.push(count + ' ' + typeVal + ' (' + fromVal + '–' + toVal + ')');
                    }
                });

                summaryBar.textContent = 'Batch Summary: ' + cards.length + ' range(s) • ' + totalPlots + ' plot(s) total'
                    + (breakdown.length ? ' — ' + breakdown.join(' + ') : '');
            }

            addBtn.addEventListener('click', function () {
                const cards = container.querySelectorAll('.plot-range-card');
                const nextIndex = cards.length;
                const lastCard = cards[cards.length - 1];
                const lastTo = parseInt(lastCard?.querySelector('.range-to')?.value || lastCard?.querySelector('.range-from')?.value || '0', 10);
                const nextFrom = lastTo > 0 ? lastTo + 1 : 1;
                const nextTo = nextFrom + 9;

                const html = template.innerHTML
                    .replace(/__INDEX__/g, String(nextIndex))
                    .replace(/__NUM__/g, String(nextIndex + 1))
                    .replace(/__NEXT_FROM__/g, String(nextFrom))
                    .replace(/__NEXT_TO__/g, String(nextTo));

                const wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                const newCard = wrapper.firstElementChild;
                container.appendChild(newCard);
                updateSummaryAndLabels();
            });

            container.addEventListener('click', function (e) {
                const btn = e.target.closest('.remove-range-btn');
                if (!btn) {
                    return;
                }
                const cards = container.querySelectorAll('.plot-range-card');
                if (cards.length <= 1) {
                    return;
                }
                btn.closest('.plot-range-card')?.remove();
                // Re-index names so ranges[0..n] stay contiguous
                container.querySelectorAll('.plot-range-card').forEach(function (card, idx) {
                    card.dataset.rangeIndex = String(idx);
                    card.querySelectorAll('[name]').forEach(function (el) {
                        el.name = el.name.replace(/ranges\[\d+\]/, 'ranges[' + idx + ']');
                    });
                });
                updateSummaryAndLabels();
            });

            container.addEventListener('input', updateSummaryAndLabels);
            container.addEventListener('change', updateSummaryAndLabels);
            updateSummaryAndLabels();
        })();
    </script>
@endsection
