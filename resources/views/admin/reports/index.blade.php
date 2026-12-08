@extends('layouts.admin')

@section('title', 'Reports Hub — ' . config('app.name'))
@section('page-title', 'Operations, Finance & Audit Reports Hub')
@section('page-subtitle', 'Filterable compliance and financial reconciliation statements with CSV export')

@section('content')
    <div class="space-y-5 w-full">
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <form method="GET" action="{{ route('admin.reports.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end w-full sm:flex-1 sm:min-w-[240px]">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Report Type</label>
                    <select name="report" class="form-control">
                        @foreach ($availableReports as $key => $label)
                            <option value="{{ $key }}" @selected($reportKey === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                    <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                    <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="btn-primary">Generate</button>
                    <a href="{{ route('admin.reports.index') }}" class="btn-secondary">Reset</a>
                </div>
            </form>

            <a href="{{ route('admin.reports.export', ['report' => $reportKey, 'from_date' => $fromDate, 'to_date' => $toDate]) }}" class="btn-primary shrink-0">
                Export CSV ↓
            </a>
        </div>

        <section class="space-y-4">
            <x-ui.table id="reports-table" :caption="$reportData['title'] . ' (' . $reportData['rows']->count() . ' rows)'">
                <thead>
                    <tr>
                        @foreach ($reportData['columns'] as $col)
                            <th scope="col">{{ $col }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportData['rows'] as $row)
                        <tr>
                            @foreach ($row as $idx => $cell)
                                @if ($idx === 0)
                                    <th scope="row">{{ $cell }}</th>
                                @else
                                    <td>{{ $cell }}</td>
                                @endif
                            @endforeach
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ count($reportData['columns']) }}" class="text-center text-slate-500 py-8">No records found for this report filter.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </section>
    </div>
@endsection
