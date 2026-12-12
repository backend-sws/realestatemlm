@props([
    'id' => 'genealogy-canvas',
    'roots' => [],
    'title' => 'Visual Team Hierarchy Canvas',
    'subtitle' => 'Drag canvas to pan, scroll or use + / - to zoom, click [-]/[+] on a branch to collapse/expand, or click any member card.',
])

<div
    id="{{ $id }}"
    data-genealogy-canvas
    class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden"
>
    <script type="application/json" data-tree-json>@json($roots)</script>

    {{-- Canvas Controls Bar --}}
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50/80 px-4 py-3">
        <div>
            <h2 class="text-sm sm:text-base font-bold text-slate-900">{{ $title }}</h2>
            <p class="text-[11px] text-slate-600">{{ $subtitle }}</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <input
                type="search"
                data-tree-search
                placeholder="Highlight ID or Name..."
                aria-label="Highlight member in tree canvas"
                class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800 w-full sm:w-44 focus:border-emerald-700 focus:outline-none"
            >
            <button type="button" data-tree-expand-all class="btn-secondary btn-sm">Expand All</button>
            <button type="button" data-tree-collapse-all class="btn-secondary btn-sm">Collapse</button>
            <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white overflow-hidden">
                <button type="button" data-tree-zoom-out aria-label="Zoom out" class="px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">−</button>
                <span data-tree-zoom-label class="px-2 text-[11px] font-mono font-semibold text-slate-700 border-x border-slate-200">100%</span>
                <button type="button" data-tree-zoom-in aria-label="Zoom in" class="px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer">+</button>
            </div>
            <button type="button" data-tree-fit class="btn-primary btn-sm">Fit Tree</button>
        </div>
    </div>

    {{-- Interactive Canvas Viewport --}}
    <div class="relative h-[440px] sm:h-[520px] w-full bg-[#F8FAFC] select-none overflow-hidden">
        <canvas data-tree-stage class="block h-full w-full cursor-grab active:cursor-grabbing"></canvas>

        {{-- Compact Legend --}}
        <div class="pointer-events-none absolute left-3 bottom-3 hidden sm:flex flex-wrap items-center gap-3 rounded-xl border border-slate-200 bg-white/90 backdrop-blur px-3 py-1.5 text-[11px] text-slate-600 shadow-2xs">
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-emerald-900"></span> Root</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-teal-700"></span> Level 1</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-sky-700"></span> Level 2+</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-red-700"></span> 3+ Months No Business</span>
            <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span> KYC Pending</span>
        </div>

        {{-- Selected Member Floating Inspector --}}
        <div
            data-tree-inspector
            class="hidden absolute left-3 right-3 sm:left-auto top-3 sm:w-72 rounded-xl border border-slate-200 bg-white/95 backdrop-blur p-4 shadow-lg text-xs space-y-2.5"
        >
            <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-2">
                <div>
                    <div data-ins-code class="font-mono text-[11px] font-bold text-emerald-900">RE-1001</div>
                    <div data-ins-name class="text-sm font-bold text-slate-900">Member Name</div>
                </div>
                <button type="button" data-ins-close aria-label="Close member details" class="rounded-md px-1.5 py-0.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700 cursor-pointer">✕</button>
            </div>
            <div class="grid grid-cols-2 gap-2 text-[11px]">
                <div class="rounded-lg bg-slate-50 px-2.5 py-1.5">
                    <span class="text-slate-500 block">Direct Team</span>
                    <strong data-ins-direct class="text-slate-900">0</strong>
                </div>
                <div class="rounded-lg bg-slate-50 px-2.5 py-1.5">
                    <span class="text-slate-500 block">Total Downlines</span>
                    <strong data-ins-total class="text-slate-900">0</strong>
                </div>
                <div class="rounded-lg bg-slate-50 px-2.5 py-1.5">
                    <span class="text-slate-500 block">KYC Status</span>
                    <strong data-ins-kyc class="text-slate-900">Verified</strong>
                </div>
                <div class="rounded-lg bg-slate-50 px-2.5 py-1.5">
                    <span class="text-slate-500 block">Joined</span>
                    <strong data-ins-joined class="text-slate-900">—</strong>
                </div>
            </div>
            <div data-ins-volume-wrap class="hidden rounded-lg bg-emerald-50/70 border border-emerald-200/70 px-2.5 py-1.5 text-[11px] text-emerald-950"></div>
            <a data-ins-profile href="#" class="hidden btn-primary btn-sm w-full justify-center">Open Member Profile →</a>
        </div>
    </div>
</div>
