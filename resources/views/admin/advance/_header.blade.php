@php
    $advNav = [
        ['route' => 'admin.advance.payment', 'label' => 'Advance Payment'],
        ['route' => 'admin.advance.repayment', 'label' => 'Advance Repayment'],
        ['route' => 'admin.advance.ledger', 'label' => 'Associate Ledger'],
    ];
@endphp

{{-- Top Analytics KPI Cards --}}
<section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 print:hidden" aria-label="Advance Analytics">
    <div style="background: linear-gradient(135deg, #2b6cb0 0%, #1a365d 100%);" class="rounded-2xl p-5 min-h-[112px] text-white shadow-md flex items-center justify-between gap-3">
        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 text-2xl font-bold">₹</span>
        <div class="text-right">
            <div class="text-[11px] font-bold uppercase tracking-wider text-white/85">Total Advance Given</div>
            <div class="mt-1 font-display text-2xl font-extrabold">₹ {{ number_format($kpis['total_advance'], 2) }}</div>
        </div>
    </div>

    <div style="background: linear-gradient(135deg, #10b981 0%, #047857 100%);" class="rounded-2xl p-5 min-h-[112px] text-white shadow-md flex items-center justify-between gap-3">
        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 text-2xl font-bold">₹</span>
        <div class="text-right">
            <div class="text-[11px] font-bold uppercase tracking-wider text-white/85">Total Repaid / Recovered</div>
            <div class="mt-1 font-display text-2xl font-extrabold">₹ {{ number_format($kpis['total_repaid'], 2) }}</div>
        </div>
    </div>

    <div style="background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);" class="rounded-2xl p-5 min-h-[112px] text-white shadow-md flex items-center justify-between gap-3">
        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 text-2xl font-bold">₹</span>
        <div class="text-right">
            <div class="text-[11px] font-bold uppercase tracking-wider text-white/85">Net Pending Balance</div>
            <div class="mt-1 font-display text-2xl font-extrabold">₹ {{ number_format($kpis['pending_balance'], 2) }}</div>
        </div>
    </div>

    <div style="background: linear-gradient(135deg, #4f46e5 0%, #312e81 100%);" class="rounded-2xl p-5 min-h-[112px] text-white shadow-md flex items-center justify-between gap-3">
        <span class="inline-flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-white/20 text-xl font-bold">#</span>
        <div class="text-right">
            <div class="text-[11px] font-bold uppercase tracking-wider text-white/85">Active Advance Accounts</div>
            <div class="mt-1 font-display text-2xl font-extrabold">{{ $kpis['active_accounts'] }}</div>
        </div>
    </div>
</section>

{{-- Sub-navigation Pills --}}
<div class="rounded-2xl border border-emerald-200 bg-white p-3 shadow-2xs print:hidden">
    <div class="flex flex-wrap items-center gap-1.5">
        @foreach ($advNav as $item)
            @php $isActive = request()->routeIs($item['route']); @endphp
            <a
                href="{{ route($item['route']) }}"
                class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-gradient-to-r from-[#034F2F] to-[#009966] text-white shadow-xs ring-2 ring-[#EC7308]/60' : 'bg-[#eaf7f0] text-[#034F2F] hover:bg-[#EC7308] hover:text-white' }}"
            >
                {{ $item['label'] }}
            </a>
        @endforeach
    </div>
</div>
