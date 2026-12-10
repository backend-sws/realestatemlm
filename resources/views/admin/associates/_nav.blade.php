@php
    $assocNav = [
        ['route' => 'admin.associates.create', 'label' => 'Add Associate'],
        ['route' => 'admin.associates.index', 'label' => 'Associate Report'],
        ['route' => 'admin.associates.kyc-report', 'label' => 'Associate KYC Report'],
        ['route' => 'admin.associates.direct-downline', 'label' => 'Direct Downline'],
        ['route' => 'admin.associates.downline-report', 'label' => 'Downline Report'],
        ['route' => 'admin.genealogy.index', 'label' => 'Treeview Report'],
        ['route' => 'admin.associates.login-report', 'label' => 'Associate Login Report'],
        ['route' => 'admin.associates.business-report', 'label' => 'Business Report'],
        ['route' => 'admin.associates.edit-rank', 'label' => 'Edit Associate Rank'],
    ];
@endphp

<div class="rounded-2xl border border-emerald-200 bg-white p-3 shadow-2xs">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($assocNav as $item)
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
