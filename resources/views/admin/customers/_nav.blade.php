@php
    $custNav = [
        ['route' => 'admin.customers.create', 'label' => 'Add Customer'],
        ['route' => 'admin.customers.index', 'label' => 'Customer Report'],
        ['route' => 'admin.customers.login-report', 'label' => 'Customer Login Report'],
    ];
@endphp

<div class="rounded-2xl border border-emerald-200 bg-white p-3 shadow-2xs">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($custNav as $item)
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
