@php
    $flowItems = [
        ['route' => 'admin.plot-management.plc', 'label' => '1. Add PLC'],
        ['route' => 'admin.plot-management.projects', 'label' => '2. Add Project'],
        ['route' => 'admin.plot-management.blocks', 'label' => '3. Add Block'],
        ['route' => 'admin.plot-management.plots.create', 'label' => '4. Add Plot'],
        ['route' => 'admin.plot-management.report', 'label' => '5. Plot Report'],
        ['route' => 'admin.plot-management.hold', 'label' => '6. Plot Hold'],
        ['route' => 'admin.plot-management.hold-report', 'label' => '7. Hold Report'],
        ['route' => 'admin.plot-management.layout', 'label' => '8. Project Layout'],
        ['route' => 'admin.plot-management.availability', 'label' => 'Plot Availability'],
    ];
@endphp

<div class="rounded-2xl border border-emerald-200 bg-white p-3 shadow-2xs">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($flowItems as $item)
            @php $isActive = request()->routeIs($item['route']); @endphp
            <a
                href="{{ route($item['route']) }}"
                class="rounded-xl px-3 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-gradient-to-r from-[#034F2F] to-[#009966] text-white shadow-xs ring-2 ring-[#EC7308]/60' : 'bg-[#eaf7f0] text-[#034F2F] hover:bg-[#EC7308] hover:text-white' }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</div>
