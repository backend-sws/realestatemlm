@extends('layouts.admin')

@section('title', 'Plot Availability — Plot Management')
@section('page-title', 'Plot Availability')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        @php
            $blocksByProject = $projects->mapWithKeys(fn ($p) => [
                $p->id => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            ]);
        @endphp

        {{-- Search Criteria & Legend --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Criteria</h2>
            </div>

            <div class="p-5 space-y-5">
                <form method="GET" action="{{ route('admin.plot-management.availability') }}" class="grid gap-4 md:grid-cols-3 items-end">
                    <div>
                        <label for="avail-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project :</label>
                        <select id="avail-project" name="project_id" class="form-control">
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected($selectedProjectId === $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="avail-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Block :</label>
                        <select id="avail-block" name="project_block_id" class="form-control">
                            <option value="">All Blocks</option>
                        </select>
                    </div>

                    <div>
                        <button type="submit" class="btn-primary">Search</button>
                    </div>
                </form>

                {{-- House Status Legend matching reference screenshot --}}
                <div class="flex flex-wrap items-center justify-around gap-4 rounded-xl border border-emerald-100 bg-[#f6fbf8] px-4 py-3">
                    <div class="flex items-center gap-2 text-xs font-bold text-[#034F2F]">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="#16a34a" aria-hidden="true">
                            <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                        </svg>
                        <span>Available</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-amber-700">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="#eab308" aria-hidden="true">
                            <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                        </svg>
                        <span>Booked / Held</span>
                    </div>
                    <div class="flex items-center gap-2 text-xs font-bold text-rose-700">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="#dc2626" aria-hidden="true">
                            <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                        </svg>
                        <span>Sold</span>
                    </div>
                </div>
            </div>
        </section>

        {{-- Visual House Availability Grid --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">
                    Plot Availability {{ $selectedProject ? '— ' . $selectedProject->name : '' }}
                </h3>
                <span class="text-xs font-semibold text-[#c25500]">{{ $plots->count() }} Plot(s)</span>
            </div>

            <div class="p-6">
                @if ($selectedProject)
                    <h4 class="text-center font-display text-xl font-bold text-[#001935] mb-6">{{ $selectedProject->name }}</h4>
                @endif

                <div class="grid gap-5 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8">
                    @forelse ($plots as $plot)
                        @php
                            $houseColor = match ($plot->status) {
                                \App\Enums\PlotStatus::Available => '#16a34a',
                                \App\Enums\PlotStatus::SoldRegistered => '#dc2626',
                                default => '#eab308',
                            };
                            $latestBooking = $plot->bookings->first();
                            $activeHold = $plot->plotHolds->first();
                            $ownerName = $latestBooking?->lead?->name
                                ?? $activeHold?->customer_name;
                            $dimension = ($plot->width_ft && $plot->length_ft)
                                ? ((int) $plot->width_ft . 'X' . (int) $plot->length_ft)
                                : '—';
                        @endphp
                        <div class="flex flex-col items-center text-center rounded-xl border border-slate-100 bg-[#fafdfb] p-3 hover:border-emerald-300 hover:shadow-xs transition">
                            <svg width="38" height="38" viewBox="0 0 24 24" fill="{{ $houseColor }}" class="mb-1.5 drop-shadow-2xs" aria-hidden="true">
                                <path d="M12 3l9 7.5V21a1 1 0 0 1-1 1h-5.5v-6.5h-5V22H4a1 1 0 0 1-1-1V10.5L12 3z" />
                            </svg>
                            <div class="font-display text-xs font-bold text-[#001935]">
                                {{ $plot->plot_number }}
                            </div>
                            <div class="mt-1 space-y-0.5 text-[11px] text-slate-600 leading-snug">
                                <div>Area : <span class="font-semibold text-slate-800">{{ number_format((float) $plot->area, 0) }}sqft.</span></div>
                                <div>Facing : <span class="font-semibold text-slate-800">{{ $plot->facing ?: '—' }}</span></div>
                                <div>Dimension : <span class="font-semibold text-slate-800">{{ $dimension }}</span></div>
                                <div>PLC : <span class="font-semibold text-slate-800">{{ $plot->plcCharge?->name ?? '—' }}</span></div>
                                @if ($ownerName)
                                    <div class="pt-1 font-bold uppercase text-[10px] text-[#034F2F] tracking-wide">
                                        {{ $ownerName }}
                                    </div>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="col-span-full text-center text-slate-500 py-10">
                            No plots found for this project/block. Use <a href="{{ route('admin.plot-management.plots.create') }}" class="font-semibold text-[#034F2F] underline">Add Plot</a> to create plots.
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </div>

    <script>
        (function () {
            const blocksByProject = @json($blocksByProject);
            const projectSelect = document.getElementById('avail-project');
            const blockSelect = document.getElementById('avail-block');
            const selectedBlockId = "{{ $selectedBlockId }}";

            function populateBlocks() {
                const pid = projectSelect.value;
                const blocks = blocksByProject[pid] || [];
                blockSelect.innerHTML = '<option value="">All Blocks</option>';
                blocks.forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (String(b.id) === String(selectedBlockId)) {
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
