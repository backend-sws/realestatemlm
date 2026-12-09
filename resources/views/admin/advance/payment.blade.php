@extends('layouts.admin')

@section('title', 'Associate Advance Payment — ' . config('app.name'))
@section('page-title', 'Associate Advance Payment')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.advance._header')

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Associate Advance Payment</h2>
            </div>

            <form method="POST" action="{{ route('admin.advance.payment.store') }}" class="p-6 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="adv-assoc-id" class="block text-xs font-semibold text-slate-700 mb-1">Associate Id *</label>
                        <select
                            id="adv-assoc-id"
                            name="associate_id"
                            required
                            onchange="document.getElementById('adv-assoc-name').value = this.options[this.selectedIndex]?.dataset?.name || '';"
                            class="form-control font-mono"
                        >
                            <option value="" data-name="">Select Associate Id</option>
                            @foreach ($associates as $assoc)
                                <option value="{{ $assoc->id }}" data-name="{{ $assoc->user?->name }}" @selected(old('associate_id') == $assoc->id)>
                                    {{ $assoc->associate_code }} — {{ $assoc->user?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="adv-assoc-name" class="block text-xs font-semibold text-slate-700 mb-1">Associate Name</label>
                        <input id="adv-assoc-name" type="text" readonly class="form-control bg-slate-100 text-slate-700" placeholder="Auto-filled">
                    </div>

                    <div>
                        <label for="adv-amount" class="block text-xs font-semibold text-slate-700 mb-1">Amount (₹) *</label>
                        <input id="adv-amount" name="amount" type="number" step="0.01" min="1" required value="{{ old('amount') }}" placeholder="e.g. 25000" class="form-control">
                    </div>
                    <div>
                        <label for="adv-date" class="block text-xs font-semibold text-slate-700 mb-1">Payment Date *</label>
                        <input id="adv-date" name="payment_date" type="date" required value="{{ old('payment_date', now()->toDateString()) }}" class="form-control">
                    </div>

                    <div>
                        <label for="adv-mode" class="block text-xs font-semibold text-slate-700 mb-1">Payment Mode *</label>
                        <select id="adv-mode" name="payment_mode" required class="form-control">
                            <option value="">Select</option>
                            @foreach (['CASH' => 'Cash', 'BANK_TRANSFER' => 'Bank Transfer', 'NEFT_IMPS' => 'NEFT / IMPS', 'UPI' => 'UPI', 'CHEQUE' => 'Cheque'] as $val => $lbl)
                                <option value="{{ $val }}" @selected(old('payment_mode') === $val)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="adv-ref" class="block text-xs font-semibold text-slate-700 mb-1">Transaction ID / Cheque No</label>
                        <input id="adv-ref" name="transaction_ref" type="text" value="{{ old('transaction_ref') }}" placeholder="UTR / Cheque / Reference No" class="form-control font-mono">
                    </div>

                    <div class="sm:col-span-2">
                        <label for="adv-notes" class="block text-xs font-semibold text-slate-700 mb-1">Remarks / Notes</label>
                        <input id="adv-notes" name="notes" type="text" value="{{ old('notes') }}" placeholder="Optional note (automatically linked to payout deduction)" class="form-control">
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" class="btn-primary">Submit</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Recent Advance Payments ({{ $recentAdvances->count() }})</h2>
            </div>
            <div class="p-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5 text-left">#</th>
                            <th class="px-3 py-2.5 text-left">Payment Date</th>
                            <th class="px-3 py-2.5 text-left">Associate ID</th>
                            <th class="px-3 py-2.5 text-left">Associate Name</th>
                            <th class="px-3 py-2.5 text-left">Payment Mode</th>
                            <th class="px-3 py-2.5 text-left">Transaction ID / Cheque</th>
                            <th class="px-3 py-2.5 text-right">Amount (₹)</th>
                            <th class="px-3 py-2.5 text-left">Notes</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($recentAdvances as $tx)
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5">{{ $loop->iteration }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $tx->payment_date?->format('d M Y') }}</td>
                                <td class="px-3 py-2.5 font-mono font-bold text-[#034F2F]">{{ $tx->associate?->associate_code }}</td>
                                <td class="px-3 py-2.5 font-semibold">{{ $tx->associate?->user?->name }}</td>
                                <td class="px-3 py-2.5">{{ $tx->payment_mode }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $tx->transaction_ref ?: '—' }}</td>
                                <td class="px-3 py-2.5 text-right font-bold text-rose-700">₹{{ number_format((float) $tx->amount, 2) }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $tx->notes }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-6 text-center text-slate-500">No advance payments recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
