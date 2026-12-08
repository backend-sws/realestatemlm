@extends('layouts.admin')

@section('title', $project->name . ' — Visual Plot Layout & Inventory')
@section('page-title', $project->project_code . ' — ' . $project->name)
@section('page-subtitle', $project->location . ' • RERA: ' . ($project->rera_number ?: $project->rera_status))

@section('content')
    @php
        $requestedTab = request()->string('tab')->toString();
        if (in_array($requestedTab, ['map', 'parcels', 'inventory'], true)) {
            $activeTab = $requestedTab;
        } elseif ($search !== '' || $statusFilter !== '' || request()->has('page')) {
            $activeTab = 'inventory';
        } else {
            $activeTab = 'map';
        }

        $totalMasterArea = $parcels->sum(fn ($p) => (float) $p->total_area);
        $totalRoadReserve = $parcels->sum(fn ($p) => (float) $p->road_common_area);
        $totalAllocatedArea = $parcels->sum(fn ($p) => $p->allocatedPlotArea());
        $totalRemainingArea = $parcels->sum(fn ($p) => $p->remainingArea());
        $sellableLayoutPlots = $layoutPlots->where('is_subdivided_parent', false);
        $availableCount = $sellableLayoutPlots->where('status', \App\Enums\PlotStatus::Available)->count();
        $heldCount = $sellableLayoutPlots->where('status', \App\Enums\PlotStatus::Held)->count();
        $bookedCount = $sellableLayoutPlots->filter(fn ($p) => in_array($p->status, [
            \App\Enums\PlotStatus::Booked,
            \App\Enums\PlotStatus::PartiallyPaid,
            \App\Enums\PlotStatus::FullyPaid,
            \App\Enums\PlotStatus::RegistryPending,
        ], true))->count();
        $soldCount = $sellableLayoutPlots->where('status', \App\Enums\PlotStatus::SoldRegistered)->count();
    @endphp

    <div class="space-y-5 w-full">
        {{-- Top Workspace Sub-Nav Bar & Quick Create Buttons --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.projects.index') }}" class="btn-secondary btn-sm">← Projects</a>
                <nav class="flex flex-wrap items-center gap-1.5" aria-label="Project Workspace Sections">
                    <a href="{{ route('admin.projects.show', ['project' => $project, 'tab' => 'map']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'map' ? 'bg-sky-100 text-sky-950 border border-sky-200' : 'text-slate-600 hover:bg-slate-100' }}">
                        Visual Plot Map ({{ $sellableLayoutPlots->count() }})
                    </a>
                    <a href="{{ route('admin.projects.show', ['project' => $project, 'tab' => 'parcels']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'parcels' ? 'bg-sky-100 text-sky-950 border border-sky-200' : 'text-slate-600 hover:bg-slate-100' }}">
                        Mother Land Bank ({{ $parcels->count() }})
                    </a>
                    <a href="{{ route('admin.projects.show', ['project' => $project, 'tab' => 'inventory']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'inventory' ? 'bg-sky-100 text-sky-950 border border-sky-200' : 'text-slate-600 hover:bg-slate-100' }}">
                        Plot Table & Pricing ({{ $plots->total() }})
                    </a>
                </nav>
            </div>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" command="show-modal" commandfor="register-parcel-modal" class="btn-secondary btn-sm">
                        + Mother Land Parcel
                    </button>
                    <button type="button" command="show-modal" commandfor="create-plot-modal" class="btn-primary btn-sm">
                        + Add Single Plot
                    </button>
                </div>
            @endif
        </div>

        {{-- Compact KPI Strip --}}
        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Master Land Parcels</div>
                <div class="mt-1 text-lg font-bold text-slate-900">{{ number_format($totalMasterArea) }} <span class="text-xs font-normal text-slate-500">sq.ft</span></div>
                <div class="text-[11px] text-slate-500">{{ $parcels->count() }} Block(s) • Roads: {{ number_format($totalRoadReserve) }}</div>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 shadow-2xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-emerald-800">Carved / Remaining</div>
                <div class="mt-1 text-lg font-bold text-emerald-950">{{ number_format($totalAllocatedArea) }} <span class="text-xs font-normal">/ {{ number_format($totalRemainingArea) }} left</span></div>
                <div class="text-[11px] text-emerald-700">Visual subdivision balance</div>
            </div>
            <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Available Sellable</div>
                <div class="mt-1 text-lg font-bold text-emerald-700">{{ $availableCount }} <span class="text-xs font-normal text-slate-500">/ {{ $sellableLayoutPlots->count() }}</span></div>
                <div class="text-[11px] text-slate-500">Ready for hold or booking</div>
            </div>
            <div class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-2xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-amber-800">Held / In Booking</div>
                <div class="mt-1 text-lg font-bold text-amber-950">{{ $heldCount }} Held • {{ $bookedCount }} Booked</div>
                <div class="text-[11px] text-amber-700">Active sales pipeline</div>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-teal-50/60 p-4 shadow-2xs">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-teal-800">Sold / Registered</div>
                <div class="mt-1 text-lg font-bold text-teal-950">{{ $soldCount }} Plots</div>
                <div class="text-[11px] text-teal-700">Registry verified closures</div>
            </div>
        </section>

        {{-- Project Brochures & RERA Documents --}}
        @php
            $projectDocs = is_array($project->documents) ? $project->documents : [];
        @endphp
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs flex flex-wrap items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="text-xs font-bold text-slate-900">Project Brochure &amp; RERA Documents ({{ count($projectDocs) }})</div>
                @if (! empty($projectDocs))
                    <div class="flex flex-wrap gap-2 pt-1">
                        @foreach ($projectDocs as $idx => $doc)
                            <a href="{{ route('documents.project', ['project' => $project, 'index' => $idx]) }}" class="inline-flex items-center gap-1 rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-900 hover:bg-sky-100 transition">
                                {{ $doc['title'] ?? 'Document' }} ↓
                            </a>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-slate-500">No project brochure or RERA PDF uploaded yet.</p>
                @endif
            </div>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                <form method="POST" action="{{ route('admin.projects.documents.store', $project) }}" enctype="multipart/form-data" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    @csrf
                    <input name="title" type="text" required placeholder="e.g. Township Brochure PDF" class="form-control text-xs w-full sm:w-44">
                    <input name="document" type="file" required accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs w-full sm:w-52">
                    <button type="submit" class="btn-secondary btn-sm">Upload Doc</button>
                </form>
            @endif
        </section>

        {{-- TAB 1: INTERACTIVE VISUAL SITE MAP --}}
        @if ($activeTab === 'map')
            <section id="visual-site-map" class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Interactive Visual Site Layout, Compass &amp; CAD Cutter</h2>
                        <p class="text-xs text-slate-600">Oriented site plan with roads, dimensions, compass directions, and inline 2D plot cutting right inside the map.</p>
                    </div>

                    {{-- Interactive Architectural Compass Rose Widget --}}
                    <div class="flex items-center gap-4 rounded-2xl border border-emerald-200/80 bg-emerald-50/40 px-4 py-2.5" data-compass-controls>
                        <svg width="46" height="46" viewBox="0 0 64 64" class="shrink-0" aria-label="Site Plan North Compass">
                            <circle cx="32" cy="32" r="28" fill="#ffffff" stroke="#cbd5e1" stroke-width="2" />
                            <polygon points="32,7 38,32 32,27 26,32" fill="#dc2626" />
                            <polygon points="32,57 38,32 32,37 26,32" fill="#475569" />
                            <text x="32" y="18" text-anchor="middle" font-size="8" font-weight="800" fill="#991b1b">N</text>
                            <text x="53" y="35" text-anchor="middle" font-size="7" font-weight="700" fill="#475569">E</text>
                            <text x="32" y="53" text-anchor="middle" font-size="7" font-weight="700" fill="#475569">S</text>
                            <text x="11" y="35" text-anchor="middle" font-size="7" font-weight="700" fill="#475569">W</text>
                        </svg>
                        <div class="space-y-1">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Filter by Compass Facing</div>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" data-compass-filter="all" aria-pressed="true" class="compass-rose-btn rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold cursor-pointer">All</button>
                                <button type="button" data-compass-filter="north" aria-pressed="false" class="compass-rose-btn rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold cursor-pointer">N ↑</button>
                                <button type="button" data-compass-filter="east" aria-pressed="false" class="compass-rose-btn rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold cursor-pointer">E →</button>
                                <button type="button" data-compass-filter="south" aria-pressed="false" class="compass-rose-btn rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold cursor-pointer">S ↓</button>
                                <button type="button" data-compass-filter="west" aria-pressed="false" class="compass-rose-btn rounded-lg border border-slate-300 bg-white px-2 py-1 text-[11px] font-bold cursor-pointer">W ←</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3">
                    <div class="flex flex-wrap items-center gap-1.5" data-map-filters>
                        <button type="button" data-map-filter="all" class="rounded-full border border-slate-300 bg-emerald-700 px-3 py-1 text-xs font-semibold text-white cursor-pointer">Active Layout ({{ $sellableLayoutPlots->count() }})</button>
                        <button type="button" data-map-filter="available" class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 cursor-pointer">Available ({{ $availableCount }})</button>
                        <button type="button" data-map-filter="held" class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 cursor-pointer">Held ({{ $heldCount }})</button>
                        <button type="button" data-map-filter="booked" class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 cursor-pointer">Booked ({{ $bookedCount }})</button>
                        <button type="button" data-map-filter="sold" class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 cursor-pointer">Sold ({{ $soldCount }})</button>
                        <button type="button" data-map-filter="subdivided" class="rounded-full border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700 cursor-pointer">Parent Splits ({{ $layoutPlots->where('is_subdivided_parent', true)->count() }})</button>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 text-[11px] font-medium text-slate-600">
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-100 border border-emerald-400"></span> Available</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-100 border border-amber-400"></span> Held</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-sky-100 border border-sky-400"></span> Booked</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-teal-200 border border-teal-600"></span> Sold</span>
                        <span class="inline-flex items-center gap-1.5"><span class="h-3 w-5 rounded bg-slate-600"></span> Road Frontage</span>
                    </div>
                </div>

                {{-- Inline 2D Visual CAD Plot Cutter Workbench (triggered on any Available plot or via selector) --}}
                @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                    <div id="inline-cad-cutter" class="hidden rounded-2xl border-2 border-emerald-300 bg-gradient-to-br from-emerald-50/50 via-white to-sky-50/40 p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-200/70 pb-3">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-800">2D Architectural Plot Cutter Workbench</div>
                                <h3 class="text-sm font-bold text-slate-900" data-cutter-heading>Cutting Plot</h3>
                            </div>
                            <button type="button" data-close-cad-cutter class="btn-secondary btn-sm">Close Cutter</button>
                        </div>

                        <form method="POST" action="#" data-cad-cutter-form class="space-y-4">
                            @csrf
                            <input type="hidden" name="redirect_tab" value="map">
                            <input type="hidden" name="internal_road_area" value="0" data-cutter-road-area>

                            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Cut Orientation</label>
                                    <select data-cutter-axis class="form-control">
                                        <option value="VERTICAL">Vertical Slice (Along Width Frontage)</option>
                                        <option value="HORIZONTAL">Horizontal Slice (Front &amp; Rear Depth)</option>
                                        <option value="GRID">2×2 Quad Grid (4 Corner Plots)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Number of Child Plots</label>
                                    <select data-cutter-parts class="form-control">
                                        <option value="2" selected>2 Plots</option>
                                        <option value="3">3 Plots</option>
                                        <option value="4">4 Plots</option>
                                        <option value="5">5 Plots</option>
                                        <option value="6">6 Plots</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Source Width × Length (ft)</label>
                                    <div class="grid grid-cols-2 gap-1.5">
                                        <input type="number" step="0.5" min="5" data-cutter-width class="form-control" placeholder="Width ft">
                                        <input type="number" step="0.5" min="5" data-cutter-length class="form-control" placeholder="Length ft">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Carve Internal Road Strip</label>
                                    <select data-cutter-internal-road class="form-control">
                                        <option value="0">0 ft (Direct Boundary Split)</option>
                                        <option value="15">15 ft Internal Access Lane</option>
                                        <option value="20">20 ft Internal Sector Road</option>
                                        <option value="30">30 ft Wide Road Between Plots</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Split Ratio (2-Way Cut %)</label>
                                    <input type="range" min="20" max="80" value="50" data-cutter-ratio class="w-full accent-emerald-700 mt-2">
                                    <div class="text-[11px] font-semibold text-emerald-800 text-center" data-cutter-ratio-label>50% / 50%</div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Child Facing Compass</label>
                                    <select data-cutter-facing class="form-control">
                                        @foreach (['North', 'East', 'South', 'West', 'North-East', 'South-East', 'North-West', 'South-West'] as $dir)
                                            <option value="{{ $dir }}">{{ $dir }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Front Road Width (ft)</label>
                                    <input type="number" step="1" min="10" value="30" data-cutter-front-road class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Rate / sq.ft (₹)</label>
                                    <input type="number" step="1" min="1" data-cutter-rate class="form-control">
                                </div>
                            </div>

                            {{-- Live Proportional 2D CAD SVG Blueprint --}}
                            <div class="rounded-2xl border border-slate-200 bg-white p-4 space-y-2">
                                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="font-bold text-slate-800" data-cutter-status>Preparing live CAD drawing...</span>
                                    <span class="text-[11px] text-slate-500">All dimensions in feet (ft) • Areas auto-validated against parent plot</span>
                                </div>
                                <div class="overflow-x-auto">
                                    <svg id="cad-cutter-svg" viewBox="0 0 720 270" class="w-full max-w-4xl mx-auto h-auto rounded-xl border border-slate-200 bg-[#fafdfb]"></svg>
                                </div>
                            </div>

                            {{-- Generated Editable Sub-Plot Fields --}}
                            <div data-cutter-pieces-list class="space-y-2"></div>

                            <div class="grid gap-3 sm:grid-cols-3 items-end pt-1">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Subdivision Audit Reason *</label>
                                    <input type="text" name="reason" required value="Visual CAD plot subdivision with road & compass dimensions" class="form-control">
                                </div>
                                <button type="submit" class="btn-primary justify-center">Confirm Visual Break &amp; Save</button>
                            </div>
                        </form>
                    </div>
                @endif

                @php
                    $groupedByParcel = $layoutPlots->groupBy(fn ($p) => $p->land_parcel_id ?? 'standalone');
                    $avgArea = max(600.0, (float) ($sellableLayoutPlots->avg('area') ?? 1200));
                @endphp

                @if ($layoutPlots->isEmpty() && $parcels->isEmpty())
                    <div class="blueprint-canvas rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">
                        Click <strong>+ Mother Land Parcel</strong> above to register a large plot and carve it visually, or <strong>+ Add Single Plot</strong>.
                    </div>
                @else
                    <div class="space-y-6">
                        @foreach ($parcels as $parcel)
                            @php
                                $sectorPlots = $groupedByParcel->get($parcel->id, collect());
                            @endphp
                            <div class="blueprint-canvas rounded-2xl border border-emerald-200/80 p-5 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-bold uppercase tracking-wider text-emerald-800">{{ $parcel->parcel_code }} — {{ $parcel->name }}</span>
                                        <span class="ml-2 text-xs text-slate-500">
                                            ({{ $sectorPlots->where('is_subdivided_parent', false)->count() }} active plots
                                            @if ($parcel->width_ft && $parcel->length_ft)
                                                • {{ (float) $parcel->width_ft }}×{{ (float) $parcel->length_ft }} ft
                                            @endif
                                            • {{ number_format($parcel->remainingArea()) }} {{ $parcel->unit }} uncarved)
                                        </span>
                                    </div>
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager) && $parcel->remainingArea() > 0)
                                        <button type="button" command="show-modal" commandfor="subdivide-parcel-{{ $parcel->id }}" class="btn-secondary btn-sm">
                                            + Carve From Remaining Land
                                        </button>
                                    @endif
                                </div>

                                {{-- 4-Side Survey Boundary & Road Orientation Strips --}}
                                <div class="rounded-lg bg-slate-800 text-slate-100 py-1.5 px-4 flex flex-wrap items-center justify-between gap-2 text-[10px] font-bold uppercase tracking-wider">
                                    <span>N Boundary: {{ $parcel->north_boundary ?: ($parcel->front_road_name ?: 'Main Highway Approach') }} ({{ $parcel->front_road_width_ft ? (int) $parcel->front_road_width_ft . ' ft Road' : '40 ft Road' }})</span>
                                    <span>W: {{ $parcel->west_boundary ?: 'Sector Lane' }} • E: {{ $parcel->east_boundary ?: 'Green Belt' }} • S: {{ $parcel->south_boundary ?: 'Phase II' }}</span>
                                </div>

                                <div class="flex flex-wrap gap-3">
                                    @foreach ($sectorPlots as $plot)
                                        @include('admin.projects.partials.visual-plot-tile', ['plot' => $plot, 'avgArea' => $avgArea])
                                    @endforeach

                                    @if ($parcel->remainingArea() > 0 && auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                                        <button type="button" command="show-modal" commandfor="subdivide-parcel-{{ $parcel->id }}" class="flex-1 min-w-[200px] rounded-xl border-2 border-dashed border-amber-300 bg-amber-50/70 p-4 text-left hover:bg-amber-100/70 transition cursor-pointer flex flex-col justify-between min-h-[120px]">
                                            <span class="text-[11px] font-bold uppercase tracking-wider text-amber-800">Unallocated Mother Land</span>
                                            <div>
                                                <div class="text-base font-bold text-amber-950">{{ number_format($parcel->remainingArea()) }} {{ $parcel->unit }}</div>
                                                <div class="text-xs font-semibold text-amber-800 mt-0.5">Click to subdivide into plots →</div>
                                            </div>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach

                        @if ($groupedByParcel->has('standalone') && $groupedByParcel->get('standalone')->isNotEmpty())
                            <div class="blueprint-canvas rounded-2xl border border-slate-200 p-5 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="text-xs font-bold uppercase tracking-wider text-slate-700">Direct / Standalone Plot Blocks</div>
                                    <span class="text-[11px] font-medium text-slate-500">Click <strong>Visual Cut / Break ✂</strong> on any Available plot to split directly here</span>
                                </div>
                                <div class="cad-road-ribbon py-1.5 px-4 rounded-lg text-center">
                                    Main Layout Approach Road (North Boundary)
                                </div>
                                <div class="flex flex-wrap gap-3">
                                    @foreach ($groupedByParcel->get('standalone') as $plot)
                                        @include('admin.projects.partials.visual-plot-tile', ['plot' => $plot, 'avgArea' => $avgArea])
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 2: MOTHER LAND BANK & PARCEL BREAKDOWN --}}
        @if ($activeTab === 'parcels')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Master Land Bank (Mother Plots & Subdivision Meters)</h2>
                    <p class="text-xs text-slate-600">Track total Khasra / Survey land area, road & amenity reserves, and carve remaining land into smaller sellable plots.</p>
                </div>

                @if ($parcels->isEmpty())
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-10 text-center text-sm text-slate-500">
                        No Master Land Parcels registered yet. Click <strong>+ Mother Land Parcel</strong> above to register your first mother plot.
                    </div>
                @else
                    <div class="grid gap-4 lg:grid-cols-2">
                        @foreach ($parcels as $parcel)
                            @php
                                $total = max(1.0, (float) $parcel->total_area);
                                $roadPct = round(((float) $parcel->road_common_area / $total) * 100, 1);
                                $allocPct = round(($parcel->allocatedPlotArea() / $total) * 100, 1);
                                $remPct = max(0, round(100 - $roadPct - $allocPct, 1));
                                $remArea = $parcel->remainingArea();
                            @endphp
                            <div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-white to-slate-50/70 p-5 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-lg bg-emerald-100 px-2.5 py-0.5 text-xs font-bold text-emerald-900">{{ $parcel->parcel_code }}</span>
                                            <h3 class="text-sm font-bold text-slate-900">{{ $parcel->name }}</h3>
                                        </div>
                                        <div class="text-xs text-slate-500 mt-1">
                                            {{ $parcel->survey_number ? 'Survey: ' . $parcel->survey_number . ' • ' : '' }}Total {{ number_format((float) $parcel->total_area) }} {{ $parcel->unit }}
                                            @if ($parcel->default_rate_per_unit)
                                                • Base ₹{{ number_format((float) $parcel->default_rate_per_unit) }}/{{ $parcel->unit }}
                                            @endif
                                        </div>
                                    </div>
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager) && $remArea > 0)
                                        <button type="button" command="show-modal" commandfor="subdivide-parcel-{{ $parcel->id }}" class="btn-primary btn-sm">
                                            Break Into Plots
                                        </button>
                                    @elseif ($remArea <= 0)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-900">100% Carved</span>
                                    @endif
                                </div>

                                <div class="space-y-1.5">
                                    <div class="h-4 w-full rounded-full overflow-hidden flex border border-slate-200 bg-white">
                                        @if ($allocPct > 0)
                                            <div style="width: {{ $allocPct }}%" class="bg-emerald-600 h-full" title="Carved Plots"></div>
                                        @endif
                                        @if ($remPct > 0)
                                            <div style="width: {{ $remPct }}%" class="bg-amber-200 h-full border-x border-dashed border-amber-400" title="Remaining Unallocated"></div>
                                        @endif
                                        @if ($roadPct > 0)
                                            <div style="width: {{ $roadPct }}%" class="road-hatch h-full" title="Roads & Parks Reserve"></div>
                                        @endif
                                    </div>
                                    <div class="flex flex-wrap justify-between gap-2 text-[11px] text-slate-600">
                                        <span><strong class="text-emerald-800">{{ number_format($parcel->allocatedPlotArea()) }} {{ $parcel->unit }}</strong> Carved ({{ $parcel->sellablePlots()->count() }} plots)</span>
                                        <span><strong class="text-amber-800">{{ number_format($remArea) }} {{ $parcel->unit }}</strong> Leftover</span>
                                        <span><strong>{{ number_format((float) $parcel->road_common_area) }} {{ $parcel->unit }}</strong> Roads/Parks</span>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 3: PAGINATED PLOT TABLE & PRICING --}}
        @if ($activeTab === 'inventory')
            <search class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <form method="GET" action="{{ route('admin.projects.show', $project) }}" class="grid gap-3 sm:grid-cols-3 items-end">
                    <input type="hidden" name="tab" value="inventory">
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
                        <a href="{{ route('admin.projects.show', ['project' => $project, 'tab' => 'inventory']) }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            <section id="plot-inventory-table" class="space-y-4">
                <x-ui.table id="project-plots-table" :caption="'Plot Inventory (' . $plots->total() . ' Plots)'">
                    <thead>
                        <tr>
                            <th scope="col">Plot No. & Lineage</th>
                            <th scope="col">Area / Dimensions</th>
                            <th scope="col">Base Price (₹)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Hold / Split / Edit / Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plots as $plot)
                            <tr>
                                <th scope="row">
                                    <div class="font-bold text-slate-900">{{ $plot->plot_number }}</div>
                                    @if ($plot->landParcel)
                                        <div class="text-[11px] font-medium text-emerald-700">{{ $plot->landParcel->parcel_code }}</div>
                                    @endif
                                    @if ($plot->parentPlot)
                                        <div class="text-[11px] text-slate-500">Split from {{ $plot->parentPlot->plot_number }}</div>
                                    @endif
                                    @if ($plot->is_subdivided_parent)
                                        <span class="inline-block mt-0.5 rounded bg-slate-200 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">SUBDIVIDED PARENT</span>
                                    @endif
                                </th>
                                <td data-label="Area">
                                    <div>{{ number_format((float) $plot->area, 0) }} {{ $plot->unit }} {{ $plot->facing ? '• ' . $plot->facing : '' }}</div>
                                    @if ($plot->width_ft && $plot->length_ft)
                                        <div class="text-[11px] text-slate-500">{{ (float) $plot->width_ft }} × {{ (float) $plot->length_ft }} ft {{ $plot->is_corner ? '• Corner' : '' }}</div>
                                    @elseif ($plot->is_corner)
                                        <div class="text-[11px] font-semibold text-amber-700">Corner Plot</div>
                                    @endif
                                </td>
                                <td data-label="Base Price" class="font-semibold text-slate-900">
                                    <div>₹{{ number_format((float) $plot->base_price) }}</div>
                                    <div class="text-[11px] font-normal text-slate-500">₹{{ number_format($plot->ratePerUnit()) }}/{{ $plot->unit }}</div>
                                </td>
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

                                            @if ($plot->status === \App\Enums\PlotStatus::Available && !$plot->is_subdivided_parent)
                                                <button type="button" command="show-modal" commandfor="split-plot-{{ $plot->id }}" class="btn-secondary btn-sm">
                                                    Split Plot
                                                </button>
                                                <form method="POST" action="{{ route('admin.plots.hold', $plot) }}" class="flex items-center gap-1">
                                                    @csrf
                                                    <input type="hidden" name="redirect_tab" value="inventory">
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
                                                <input type="hidden" name="redirect_tab" value="inventory">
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
                        {{ $plots->appends(['tab' => 'inventory'])->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- Register Mother Land & Add Single Plot Modals --}}
        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
            <x-ui.modal id="register-parcel-modal" title="Register Mother Land Parcel (Bada Plot / Khasra)">
                <form method="POST" action="{{ route('admin.projects.parcels.store', $project) }}" class="space-y-4" data-validate>
                    @csrf
                    <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Parcel / Sector Code *</label>
                            <input name="parcel_code" type="text" required placeholder="SEC-A" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mother Land Title *</label>
                            <input name="name" type="text" required placeholder="Main Highway Front Mother Plot" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Khasra / Survey No.</label>
                            <input name="survey_number" type="text" placeholder="Khata 12 / Khasra 421" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Total Area *</label>
                            <input name="total_area" type="number" step="0.01" required placeholder="20000" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Roads & Parks Reserve</label>
                            <input name="road_common_area" type="number" step="0.01" value="0" placeholder="4000" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Unit *</label>
                            <select name="unit" class="form-control" required>
                                <option value="sq.ft">sq.ft</option>
                                <option value="sq.yd">sq.yd</option>
                                <option value="gaj">gaj</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Width (ft)</label>
                            <input name="width_ft" type="number" step="0.5" placeholder="200" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Length (ft)</label>
                            <input name="length_ft" type="number" step="0.5" placeholder="100" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Front Road Name</label>
                            <input name="front_road_name" type="text" placeholder="40 ft Highway Approach" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Front Road Width (ft)</label>
                            <input name="front_road_width_ft" type="number" step="1" value="40" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">North Boundary</label>
                            <input name="north_boundary" type="text" placeholder="40 ft Main Road" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">East Boundary</label>
                            <input name="east_boundary" type="text" placeholder="Green Park / Phase 2" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">South Boundary</label>
                            <input name="south_boundary" type="text" placeholder="30 ft Sector Road" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">West Boundary</label>
                            <input name="west_boundary" type="text" placeholder="Adjacent Block" class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Default Rate / Unit (₹)</label>
                            <input name="default_rate_per_unit" type="number" step="0.01" placeholder="1800" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">+ Register Mother Land</button>
                    </div>
                </form>
            </x-ui.modal>

            <x-ui.modal id="create-plot-modal" title="Add Single Plot to Inventory">
                <form method="POST" action="{{ route('admin.projects.plots.store', $project) }}" class="space-y-4" data-validate>
                    @csrf
                    <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mother Land Parcel</label>
                            <select name="land_parcel_id" class="form-control">
                                <option value="">Standalone Plot</option>
                                @foreach ($parcels as $parcel)
                                    <option value="{{ $parcel->id }}">{{ $parcel->parcel_code }} — {{ number_format($parcel->remainingArea()) }} {{ $parcel->unit }} free</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Number *</label>
                            <input name="plot_number" type="text" required placeholder="A-101" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Block / Sector</label>
                            <input name="block_sector" type="text" placeholder="Sector A" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Area *</label>
                            <input name="area" type="number" step="0.01" required placeholder="1200" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Width (ft)</label>
                            <input name="width_ft" type="number" step="0.5" placeholder="30" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Length (ft)</label>
                            <input name="length_ft" type="number" step="0.5" placeholder="40" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Unit *</label>
                            <input name="unit" type="text" value="sq.ft" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Facing Compass</label>
                            <select name="facing" class="form-control">
                                <option value="East">East</option>
                                <option value="North">North</option>
                                <option value="West">West</option>
                                <option value="South">South</option>
                                <option value="North-East">North-East</option>
                                <option value="South-East">South-East</option>
                                <option value="North-West">North-West</option>
                                <option value="South-West">South-West</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Front Road (ft)</label>
                            <input name="front_road_width_ft" type="number" step="1" value="30" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Side Road (Corner ft)</label>
                            <input name="side_road_width_ft" type="number" step="1" placeholder="20" class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Base Price (₹) *</label>
                            <input name="base_price" type="number" step="0.01" required placeholder="2000000" class="form-control">
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="is_corner" value="1" class="h-4 w-4 accent-emerald-800">
                        <span>Corner Plot</span>
                    </label>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">+ Add Plot</button>
                    </div>
                </form>
            </x-ui.modal>

            {{-- Subdivide Master Land Parcel Modals --}}
            @foreach ($parcels as $parcel)
                @php
                    $remArea = $parcel->remainingArea();
                @endphp
                <x-ui.modal id="subdivide-parcel-{{ $parcel->id }}" :title="'Subdivide Mother Land — ' . $parcel->parcel_code . ' (' . number_format($remArea) . ' ' . $parcel->unit . ' left)'">
                    <form
                        method="POST"
                        action="{{ route('admin.parcels.subdivide', $parcel) }}"
                        class="space-y-4"
                        data-subdivide-form
                        data-parcel-code="{{ $parcel->parcel_code }}"
                        data-remaining-area="{{ $remArea }}"
                        data-unit="{{ $parcel->unit }}"
                        data-default-rate="{{ $parcel->default_rate_per_unit ?? 1500 }}"
                    >
                        @csrf
                        <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
                        <input type="hidden" name="mode" value="UNIFORM" data-subdivide-mode>

                        <div class="flex items-center gap-2">
                            <button type="button" data-mode-btn="UNIFORM" class="rounded-lg border border-slate-300 bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white cursor-pointer">Uniform Grid Carve</button>
                            <button type="button" data-mode-btn="CUSTOM" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 cursor-pointer">Custom Variable Sizes</button>
                        </div>

                        <div data-mode-panel="UNIFORM" class="grid gap-3 sm:grid-cols-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Prefix *</label>
                                <input type="text" name="prefix" value="{{ $parcel->parcel_code }}-" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Start Number *</label>
                                <input type="number" name="start_number" value="{{ $parcel->plots->count() + 101 }}" min="1" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">How Many Plots *</label>
                                <input type="number" name="count" value="4" min="1" max="100" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Width (ft)</label>
                                <input type="number" step="0.01" name="width_ft" value="30" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Length (ft)</label>
                                <input type="number" step="0.01" name="length_ft" value="40" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Area / Plot ({{ $parcel->unit }}) *</label>
                                <input type="number" step="0.01" name="area" value="{{ min(1200, max(100, $remArea)) }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rate / {{ $parcel->unit }} (₹)</label>
                                <input type="number" step="0.01" name="rate_per_unit" value="{{ $parcel->default_rate_per_unit ?? 1500 }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Or Fixed Price / Plot (₹)</label>
                                <input type="number" step="0.01" name="base_price" placeholder="Auto from Rate" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Facing</label>
                                <input type="text" name="facing" value="{{ $parcel->facing_default ?? 'East' }}" class="form-control">
                            </div>
                            <div class="sm:col-span-3">
                                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <input type="checkbox" name="mark_edges_corner" value="1" checked class="h-4 w-4 accent-emerald-800">
                                    <span>Mark first & last plots in row as Corner Plots</span>
                                </label>
                            </div>
                        </div>

                        <div data-mode-panel="CUSTOM" class="hidden space-y-3">
                            <div data-custom-pieces-list class="space-y-2">
                                <div data-piece-row="1" class="grid gap-2 sm:grid-cols-5 items-end bg-slate-50 p-2.5 rounded-lg border border-slate-200">
                                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Plot No. *</label><input type="text" name="pieces[0][plot_number]" data-piece-number value="{{ $parcel->parcel_code }}-101" required class="form-control"></div>
                                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Area ({{ $parcel->unit }}) *</label><input type="number" step="0.01" name="pieces[0][area]" data-piece-area value="{{ min(1500, max(100, $remArea)) }}" required class="form-control"></div>
                                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Facing</label><input type="text" name="pieces[0][facing]" value="East" class="form-control"></div>
                                    <div><label class="block text-[10px] font-semibold text-slate-600 mb-1">Base Price (₹) *</label><input type="number" step="0.01" name="pieces[0][base_price]" data-piece-price value="{{ round(min(1500, max(100, $remArea)) * ($parcel->default_rate_per_unit ?? 1500)) }}" required class="form-control"></div>
                                    <label class="flex items-center gap-1.5 text-xs font-semibold text-slate-700 pb-2"><input type="checkbox" name="pieces[0][is_corner]" value="1" class="h-4 w-4 accent-emerald-800"> Corner</label>
                                </div>
                            </div>
                            <button type="button" data-add-custom-piece class="btn-secondary btn-sm">+ Add Custom Plot Piece</button>
                        </div>

                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 space-y-2">
                            <div class="text-xs" data-subdivide-summary>Calculating blueprint...</div>
                            <div class="grid gap-2 grid-cols-2 sm:grid-cols-4" data-subdivide-preview></div>
                        </div>

                        <div class="flex justify-end pt-1">
                            <button type="submit" class="btn-primary">Create Subdivided Plots</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
        @endif

        {{-- Visual Plot Inspector, Edit & Split Modals --}}
        @foreach ($layoutPlots as $plot)
            <x-ui.modal id="inspect-plot-{{ $plot->id }}" :title="'Plot ' . $plot->plot_number . ' — Blueprint Inspector'">
                <div class="space-y-4">
                    <div class="grid gap-3 sm:grid-cols-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs">
                        <div>
                            <div class="text-slate-500">Area & Dimensions</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ number_format((float) $plot->area) }} {{ $plot->unit }}</div>
                            @if ($plot->width_ft && $plot->length_ft)
                                <div class="text-slate-600">{{ (float) $plot->width_ft }} × {{ (float) $plot->length_ft }} ft</div>
                            @endif
                        </div>
                        <div>
                            <div class="text-slate-500">Net Price & Rate</div>
                            <div class="font-bold text-emerald-900 mt-0.5">₹{{ number_format($plot->netPrice()) }}</div>
                            <div class="text-slate-600">₹{{ number_format($plot->ratePerUnit()) }} / {{ $plot->unit }}</div>
                        </div>
                        <div>
                            <div class="text-slate-500">Lineage & Facing</div>
                            <div class="font-bold text-slate-900 mt-0.5">{{ $plot->facing ?? 'Standard' }} {{ $plot->is_corner ? '• Corner' : '' }}</div>
                            <div class="text-slate-600">
                                {{ $plot->landParcel?->parcel_code ?? 'Direct' }}
                                {{ $plot->parentPlot ? ' ← Split from ' . $plot->parentPlot->plot_number : '' }}
                            </div>
                        </div>
                    </div>

                    @if ($plot->childPlots->isNotEmpty())
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs">
                            <div class="font-bold text-slate-800 mb-1">Subdivided Child Plots Created From {{ $plot->plot_number }}:</div>
                            <div class="flex flex-wrap gap-1.5">
                                @foreach ($plot->childPlots as $child)
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-900">{{ $child->plot_number }} ({{ number_format((float) $child->area) }} {{ $child->unit }})</span>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                        <div class="flex flex-wrap gap-2 pt-2 border-t border-slate-100">
                            <button type="button" data-close-parent-dialog command="show-modal" commandfor="edit-plot-{{ $plot->id }}" class="btn-secondary btn-sm">
                                Edit Specs & Price
                            </button>
                            @if ($plot->status === \App\Enums\PlotStatus::Available && !$plot->is_subdivided_parent)
                                <button type="button" data-close-parent-dialog command="show-modal" commandfor="split-plot-{{ $plot->id }}" class="btn-primary btn-sm">
                                    Break / Split Into Smaller Plots
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            </x-ui.modal>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
                <x-ui.modal id="edit-plot-{{ $plot->id }}" :title="'Edit Plot — ' . $plot->plot_number">
                    <form method="POST" action="{{ route('admin.plots.update', $plot) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Plot Number *</label>
                                <input type="text" name="plot_number" value="{{ $plot->plot_number }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Block / Sector</label>
                                <input type="text" name="block_sector" value="{{ $plot->block_sector }}" class="form-control">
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
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Width (ft)</label>
                                <input type="number" step="0.01" name="width_ft" value="{{ $plot->width_ft }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Length (ft)</label>
                                <input type="number" step="0.01" name="length_ft" value="{{ $plot->length_ft }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Facing Compass</label>
                                <input type="text" name="facing" value="{{ $plot->facing }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Front Road (ft)</label>
                                <input type="number" step="1" name="front_road_width_ft" value="{{ $plot->front_road_width_ft }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Side Road (ft)</label>
                                <input type="number" step="1" name="side_road_width_ft" value="{{ $plot->side_road_width_ft }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Base Price (₹) *</label>
                                <input type="number" step="0.01" name="base_price" value="{{ $plot->base_price }}" required class="form-control">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                    <input type="checkbox" name="is_corner" value="1" @checked($plot->is_corner) class="h-4 w-4 accent-emerald-800">
                                    <span>Corner Plot</span>
                                </label>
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

                @if ($plot->status === \App\Enums\PlotStatus::Available && !$plot->is_subdivided_parent)
                    <x-ui.modal id="split-plot-{{ $plot->id }}" :title="'Break Plot ' . $plot->plot_number . ' (' . number_format((float) $plot->area) . ' ' . $plot->unit . ') Into Smaller Plots'">
                        <form
                            method="POST"
                            action="{{ route('admin.plots.split', $plot) }}"
                            class="space-y-4"
                            data-split-form
                            data-parent-area="{{ (float) $plot->area }}"
                            data-parent-price="{{ (float) $plot->base_price }}"
                            data-parent-number="{{ $plot->plot_number }}"
                            data-unit="{{ $plot->unit }}"
                            data-facing="{{ $plot->facing ?? 'East' }}"
                        >
                            @csrf
                            <input type="hidden" name="redirect_tab" value="{{ $activeTab }}">
                            <p class="rounded-xl bg-amber-50 border border-amber-200 p-3 text-xs text-amber-900">
                                Breaking <strong>{{ $plot->plot_number }}</strong> locks the parent plot as a Subdivided Parent and creates the smaller sellable plots below with full lineage traceability.
                            </p>

                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-semibold text-slate-600">Quick Equal Split:</span>
                                <button type="button" data-split-preset="2" class="btn-secondary btn-sm">2 Halves</button>
                                <button type="button" data-split-preset="3" class="btn-secondary btn-sm">3 Parts</button>
                                <button type="button" data-split-preset="4" class="btn-secondary btn-sm">4 Quarters</button>
                                <button type="button" data-add-split-piece class="btn-secondary btn-sm">+ Add Piece</button>
                            </div>

                            <div class="space-y-1.5">
                                <div data-split-status class="text-xs font-semibold text-emerald-800"></div>
                                <div data-split-blueprint-bar class="flex rounded-xl overflow-hidden border border-slate-200 bg-slate-100"></div>
                            </div>

                            <div data-split-pieces-list class="space-y-2 max-h-64 overflow-y-auto pr-1"></div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Subdivision Reason *</label>
                                <input type="text" name="reason" required value="Subdivided large plot into smaller residential units" class="form-control">
                            </div>

                            <div class="flex justify-end pt-2">
                                <button type="submit" class="btn-primary">Confirm Break & Create Plots</button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif
            @endif
        @endforeach
    </div>
@endsection
