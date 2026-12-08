@props([
    'tab',
    'fromDate' => null,
    'toDate' => null,
    'search' => null,
    'showDates' => true,
    'searchPlaceholder' => 'Search by ID, name, plot, booking...',
])

<form method="GET" action="{{ route('associate.dashboard') }}" class="flex flex-wrap items-end gap-3 mb-4 rounded-xl border border-slate-200 bg-slate-50/70 p-3 print:hidden">
    <input type="hidden" name="tab" value="{{ $tab }}">

    @if ($showDates)
        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">From Date</label>
            <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
        </div>
        <div>
            <label class="block text-[11px] font-semibold text-slate-700 mb-1">To Date</label>
            <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
        </div>
    @endif

    <div class="flex-1 min-w-[200px]">
        <label class="block text-[11px] font-semibold text-slate-700 mb-1">Search</label>
        <input type="text" name="search" value="{{ $search }}" placeholder="{{ $searchPlaceholder }}" class="form-control">
    </div>

    <div class="flex items-center gap-2">
        <button type="submit" class="btn-primary btn-sm">Filter</button>
        <a href="{{ route('associate.dashboard', ['tab' => $tab]) }}" class="btn-secondary btn-sm">Reset</a>
    </div>
</form>
