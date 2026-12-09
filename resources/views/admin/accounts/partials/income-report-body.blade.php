<div class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Total {{ $title }}</p>
            <p class="mt-2 text-2xl font-bold">₹{{ number_format($totalIncome, 2) }}</p>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 p-5 text-white shadow-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-300">Commission Entries</p>
            <p class="mt-2 text-2xl font-bold">{{ $entries->count() }}</p>
        </div>
    </div>

    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
        <div class="admin-card-header px-6 py-4">
            <h2 class="font-display text-base font-bold text-slate-900">Search Criteria</h2>
        </div>
        <form method="GET" action="{{ route($routeName) }}" class="p-6 space-y-4">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Closing Period</label>
                    <select name="closing_id" class="form-control">
                        <option value="">Select Closing Period</option>
                        @foreach ($closings as $closing)
                            <option value="{{ $closing->id }}" @selected((string) $closingId === (string) $closing->id)>
                                {{ $closing->batch_code }} ({{ $closing->period_start?->format('d-m-Y') }} to {{ $closing->period_end?->format('d-m-Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Associate Id / Name</label>
                    <input type="text" name="associate_id" value="{{ $associateCode }}" placeholder="e.g., RE-1001" class="form-control">
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="submit" class="btn-primary">Search</button>
                <a href="{{ route($routeName) }}" class="btn-danger">Cancel</a>
                <a href="{{ route($routeName, array_filter(['closing_id' => $closingId, 'associate_id' => $associateCode, 'export' => 'csv'])) }}" class="btn-outline">Excel (CSV)</a>
            </div>
        </form>
    </section>

    <x-ui.table id="{{ $tableId }}" :caption="$title">
        <thead>
            <tr>
                <th scope="col">#</th>
                <th scope="col">Closing Period</th>
                <th scope="col">Associate ID</th>
                <th scope="col">Associate Name</th>
                <th scope="col">Booking ID</th>
                <th scope="col">Plot</th>
                <th scope="col">Rate %</th>
                <th scope="col">Income (₹)</th>
                <th scope="col">Status</th>
                <th scope="col">Date</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($entries as $idx => $entry)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="font-mono text-xs">{{ $entry->payoutBatch?->batch_code ?? 'Unclosed' }}</td>
                    <th scope="row" class="font-mono font-semibold">{{ $entry->associate?->associate_code }}</th>
                    <td>{{ $entry->associate?->user?->name }}</td>
                    <td class="font-mono text-xs">{{ $entry->booking?->booking_number ?? '—' }}</td>
                    <td>{{ $entry->booking?->plot?->project?->name }} / {{ $entry->booking?->plot?->plot_number }}</td>
                    <td>{{ number_format((float) $entry->differential_rate, 2) }}%</td>
                    <td class="font-bold text-emerald-700">₹{{ number_format((float) $entry->amount, 2) }}</td>
                    <td>{{ $entry->status->label() }}</td>
                    <td class="text-xs text-slate-500">{{ $entry->created_at?->format('d-m-Y') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="10" class="text-center py-8 text-slate-500">No {{ strtolower($title) }} records found.</td>
                </tr>
            @endforelse
        </tbody>
    </x-ui.table>
</div>
