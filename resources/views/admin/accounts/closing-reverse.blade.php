@extends('layouts.admin')

@section('title', 'Reverse Closing — ' . config('app.name'))
@section('page-title', 'Reverse Closing')
@section('page-subtitle', 'Dashboard › Accounts › Reverse Closing')

@section('content')
    <div class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Closing Reverse</h2>
                <p class="text-xs text-slate-500 mt-0.5">Select a non-paid closing period to reverse. All linked commission entries will return to Approved (unclosed) status.</p>
            </div>
            <form method="POST" action="{{ route('admin.accounts.closing-reverse.store') }}" class="p-6 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Closing Period *</label>
                        <select name="closing_batch_id" required class="form-control">
                            <option value="">Select Closing Period</option>
                            @foreach ($reversibleClosings as $closing)
                                <option value="{{ $closing->id }}" @selected((string) old('closing_batch_id') === (string) $closing->id)>
                                    {{ $closing->batch_code }} ({{ $closing->period_start?->format('d-m-Y') }} to {{ $closing->period_end?->format('d-m-Y') }}) — ₹{{ number_format((float) $closing->total_payable, 2) }} [{{ $closing->status->label() }}]
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Reversal Reason (Optional)</label>
                        <input type="text" name="reason" value="{{ old('reason') }}" placeholder="e.g., Date range correction" class="form-control">
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary" onclick="return confirm('Reverse selected closing period and restore commissions?')">Reverse</button>
                    <a href="{{ route('admin.accounts.closing-reverse') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <x-ui.table id="accounts-reversed-closings-table" caption="Reversed Closing History">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Closing Code</th>
                    <th scope="col">Period</th>
                    <th scope="col">Payable (₹)</th>
                    <th scope="col">Status</th>
                    <th scope="col">Notes</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reversedHistory as $idx => $closing)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <th scope="row" class="font-mono font-semibold">{{ $closing->batch_code }}</th>
                        <td>{{ $closing->period_start?->format('d-m-Y') }} to {{ $closing->period_end?->format('d-m-Y') }}</td>
                        <td>₹{{ number_format((float) $closing->total_payable, 2) }}</td>
                        <td><span class="rounded-full bg-rose-100 text-rose-800 px-2.5 py-0.5 text-xs font-bold">{{ $closing->status->label() }}</span></td>
                        <td class="text-xs text-slate-600">{{ $closing->notes ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-8 text-slate-500">No reversed closings yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
