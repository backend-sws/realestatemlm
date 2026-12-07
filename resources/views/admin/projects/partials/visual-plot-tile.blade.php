@php
    $status = $plot->status;
    if ($plot->is_subdivided_parent) {
        $bucket = 'subdivided';
        $tileClass = 'border-dashed border-slate-300 bg-slate-100/80 text-slate-600 hidden';
        $badgeClass = 'bg-slate-200 text-slate-700';
        $badgeLabel = 'Subdivided Parent';
    } elseif ($status === \App\Enums\PlotStatus::Available) {
        $bucket = 'available';
        $tileClass = 'border-emerald-300 bg-emerald-50/85 text-emerald-950 hover:border-emerald-500';
        $badgeClass = 'bg-emerald-100 text-emerald-900';
        $badgeLabel = 'Available';
    } elseif ($status === \App\Enums\PlotStatus::Held) {
        $bucket = 'held';
        $tileClass = 'border-amber-300 bg-amber-50/90 text-amber-950 hover:border-amber-500';
        $badgeClass = 'bg-amber-100 text-amber-900';
        $badgeLabel = 'Held 48h';
    } elseif (in_array($status, [
        \App\Enums\PlotStatus::Booked,
        \App\Enums\PlotStatus::PartiallyPaid,
        \App\Enums\PlotStatus::FullyPaid,
        \App\Enums\PlotStatus::RegistryPending,
    ], true)) {
        $bucket = 'booked';
        $tileClass = 'border-sky-300 bg-sky-50/90 text-sky-950 hover:border-sky-500';
        $badgeClass = 'bg-sky-100 text-sky-900';
        $badgeLabel = $status->label();
    } elseif ($status === \App\Enums\PlotStatus::SoldRegistered) {
        $bucket = 'sold';
        $tileClass = 'border-teal-500 bg-teal-100/80 text-teal-950 hover:border-teal-700';
        $badgeClass = 'bg-teal-200 text-teal-950';
        $badgeLabel = 'Sold';
    } else {
        $bucket = 'subdivided';
        $tileClass = 'border-slate-300 bg-slate-100 text-slate-700';
        $badgeClass = 'bg-slate-200 text-slate-800';
        $badgeLabel = $status->label();
    }

    $facingNormalized = strtolower(trim((string) ($plot->facing ?? '')));
    $compassBadge = match (true) {
        str_contains($facingNormalized, 'north-east') || $facingNormalized === 'ne' => 'NE ↗',
        str_contains($facingNormalized, 'north-west') || $facingNormalized === 'nw' => 'NW ↖',
        str_contains($facingNormalized, 'south-east') || $facingNormalized === 'se' => 'SE ↘',
        str_contains($facingNormalized, 'south-west') || $facingNormalized === 'sw' => 'SW ↙',
        str_contains($facingNormalized, 'north') || $facingNormalized === 'n' => 'N ↑',
        str_contains($facingNormalized, 'south') || $facingNormalized === 's' => 'S ↓',
        str_contains($facingNormalized, 'east') || $facingNormalized === 'e' => 'E →',
        str_contains($facingNormalized, 'west') || $facingNormalized === 'w' => 'W ←',
        default => 'Compass',
    };

    $facingKey = match (true) {
        str_contains($facingNormalized, 'north') => 'north',
        str_contains($facingNormalized, 'east') => 'east',
        str_contains($facingNormalized, 'south') => 'south',
        str_contains($facingNormalized, 'west') => 'west',
        default => 'other',
    };

    $frontRoadLabel = $plot->front_road_width_ft
        ? ((int) $plot->front_road_width_ft . ' ft Road')
        : ($plot->landParcel?->front_road_width_ft ? ((int) $plot->landParcel->front_road_width_ft . ' ft Road') : 'Approach Road');

    $scaleBasis = (int) min(360, max(195, round(((float) $plot->area / max(1.0, $avgArea)) * 215)));
@endphp

<div
    data-plot-tile
    data-plot-bucket="{{ $bucket }}"
    data-plot-facing="{{ $facingKey }}"
    style="flex: 1 1 {{ $scaleBasis }}px; max-width: 380px;"
    class="plot-tile border relative overflow-hidden p-0 {{ $tileClass }}"
>
    {{-- Road Edge Ribbon along top for North/Standard frontage --}}
    <div class="cad-road-ribbon px-3 py-1 flex items-center justify-between gap-2">
        <span>{{ $frontRoadLabel }} ({{ $plot->facing ?? 'Front' }})</span>
        @if ($plot->side_road_width_ft || $plot->is_corner)
            <span class="rounded bg-amber-400/90 text-slate-950 px-1.5 py-0.2 text-[8px] font-extrabold">
                {{ $plot->side_road_width_ft ? '+ ' . (int) $plot->side_road_width_ft . 'ft Side' : '2-Side Corner' }}
            </span>
        @endif
    </div>

    {{-- Main Clickable Blueprint Body --}}
    <button
        type="button"
        command="show-modal"
        commandfor="inspect-plot-{{ $plot->id }}"
        class="w-full flex-1 p-3 text-left flex flex-col justify-between gap-2 cursor-pointer"
    >
        @if ($plot->width_ft && $plot->length_ft)
            <div class="cad-dimension-line">
                <span>{{ (float) $plot->width_ft }} ft W</span>
            </div>
        @endif

        <div class="flex items-start justify-between gap-1.5 w-full">
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="font-display text-sm font-bold tracking-tight">{{ $plot->plot_number }}</span>
                    <span class="rounded border border-current/20 bg-white/80 px-1.5 py-0.5 text-[9px] font-bold">{{ $compassBadge }}</span>
                </div>
                @if ($plot->parentPlot)
                    <div class="text-[10px] opacity-80 mt-0.5">Split from {{ $plot->parentPlot->plot_number }}</div>
                @endif
            </div>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-bold shrink-0 {{ $badgeClass }}">{{ $badgeLabel }}</span>
        </div>

        <div class="flex items-end justify-between gap-2 w-full border-t border-current/15 pt-2">
            <div>
                <div class="text-xs font-bold">{{ number_format((float) $plot->area) }} {{ $plot->unit }}</div>
                @if ($plot->width_ft && $plot->length_ft)
                    <div class="text-[10px] opacity-80">{{ (float) $plot->width_ft }} ft × {{ (float) $plot->length_ft }} ft</div>
                @else
                    <div class="text-[10px] opacity-70">₹{{ number_format($plot->ratePerUnit()) }}/{{ $plot->unit }}</div>
                @endif
            </div>
            <div class="text-right">
                <div class="text-xs font-bold">₹{{ number_format((float) $plot->base_price) }}</div>
                <div class="text-[10px] opacity-75">Inspect Specs →</div>
            </div>
        </div>
    </button>

    {{-- Direct In-Map Visual Break Button for Available Plots --}}
    @if ($status === \App\Enums\PlotStatus::Available && !$plot->is_subdivided_parent && auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::ProjectManager))
        <div class="border-t border-emerald-200/80 bg-white/80 px-3 py-1.5 flex items-center justify-between gap-2">
            <span class="text-[10px] font-medium text-emerald-900">Ready for sale or split</span>
            <button
                type="button"
                data-open-cad-cutter
                data-plot-id="{{ $plot->id }}"
                data-plot-number="{{ $plot->plot_number }}"
                data-area="{{ (float) $plot->area }}"
                data-unit="{{ $plot->unit }}"
                data-width-ft="{{ $plot->width_ft ? (float) $plot->width_ft : '' }}"
                data-length-ft="{{ $plot->length_ft ? (float) $plot->length_ft : '' }}"
                data-base-price="{{ (float) $plot->base_price }}"
                data-facing="{{ $plot->facing ?? 'East' }}"
                data-front-road="{{ $plot->front_road_width_ft ? (float) $plot->front_road_width_ft : ($plot->landParcel?->front_road_width_ft ? (float) $plot->landParcel->front_road_width_ft : 30) }}"
                data-split-action="{{ route('admin.plots.split', $plot) }}"
                class="rounded-md bg-emerald-700 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-emerald-800 cursor-pointer"
            >
                Visual Cut / Break ✂
            </button>
        </div>
    @endif
</div>
