@extends('layouts.admin')

@section('title', 'Associate Ledger Report — ' . config('app.name'))
@section('page-title', 'Associate Ledger Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.advance._header')

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden print:hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Search Criteria</h2>
            </div>

            <form method="GET" action="{{ route('admin.advance.ledger') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-12 items-center">
                    <label for="led-assoc-id" class="sm:col-span-2 text-xs font-semibold text-slate-700">Associate Id</label>
                    <div class="sm:col-span-5">
                        <select id="led-assoc-id" name="associate_id" class="form-control font-mono">
                            <option value="">All Associates</option>
                            @foreach ($associates as $assoc)
                                <option value="{{ $assoc->associate_code }}" @selected($associateCode === $assoc->associate_code)>
                                    {{ $assoc->associate_code }} — {{ $assoc->user?->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.advance.ledger') }}" class="btn-danger">Cancel</a>
                    <button type="button" onclick="window.print()" class="rounded-lg bg-sky-500 hover:bg-sky-600 px-4 py-2 text-xs font-bold text-white transition cursor-pointer">PDF / Print</button>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Associate Ledger List</h2>
            </div>

            <div class="p-6 space-y-5">
                <div class="text-center">
                    <h3 class="font-display text-lg font-bold text-slate-900">Associate Ledger</h3>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2 text-xs text-slate-700 border-b border-slate-200 pb-3">
                        <div class="sm:text-left">
                            <strong>Associate Id:</strong>
                            <span class="font-mono font-bold text-[#034F2F]">{{ $selectedAssociate?->associate_code ?? 'All Associates' }}</span>
                        </div>
                        <div class="sm:text-right">
                            <strong>Associate Name:</strong>
                            <span class="font-bold text-slate-900">{{ $selectedAssociate?->user?->name ?? 'Consolidated' }}</span>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto border border-slate-200 rounded-lg">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="bg-slate-50 text-slate-700 font-semibold">
                            <tr>
                                <th class="px-3 py-2.5 text-left">#</th>
                                <th class="px-3 py-2.5 text-left">Date</th>
                                <th class="px-3 py-2.5 text-left">Associate ID</th>
                                <th class="px-3 py-2.5 text-left">Associate Name</th>
                                <th class="px-3 py-2.5 text-left">Type</th>
                                <th class="px-3 py-2.5 text-left">Mode / Ref</th>
                                <th class="px-3 py-2.5 text-right">Debit (Advance ₹)</th>
                                <th class="px-3 py-2.5 text-right">Credit (Repaid ₹)</th>
                                <th class="px-3 py-2.5 text-right">Running Balance (₹)</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white">
                            @forelse ($ledgerRows as $row)
                                @php $tx = $row['tx']; @endphp
                                <tr class="hover:bg-slate-50">
                                    <td class="px-3 py-2.5">{{ $loop->iteration }}</td>
                                    <td class="px-3 py-2.5 font-mono">{{ $tx->payment_date?->format('d M Y') }}</td>
                                    <td class="px-3 py-2.5 font-mono font-bold text-[#034F2F]">{{ $tx->associate?->associate_code }}</td>
                                    <td class="px-3 py-2.5 font-semibold">{{ $tx->associate?->user?->name }}</td>
                                    <td class="px-3 py-2.5">
                                        <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $tx->type === 'ADVANCE' ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800' }}">
                                            {{ $tx->type }}
                                        </span>
                                    </td>
                                    <td class="px-3 py-2.5 font-mono text-slate-600">{{ $tx->payment_mode ?: '—' }} {{ $tx->transaction_ref ? '(' . $tx->transaction_ref . ')' : '' }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-rose-700">{{ $row['debit'] > 0 ? '₹' . number_format($row['debit'], 2) : '—' }}</td>
                                    <td class="px-3 py-2.5 text-right font-semibold text-emerald-700">{{ $row['credit'] > 0 ? '₹' . number_format($row['credit'], 2) : '—' }}</td>
                                    <td class="px-3 py-2.5 text-right font-bold text-slate-900">₹{{ number_format($row['balance'], 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-3 py-8 text-center text-slate-500">No advance or repayment entries found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        @if ($ledgerRows->isNotEmpty())
                            <tfoot class="bg-slate-50 font-bold text-slate-900 border-t border-slate-300">
                                <tr>
                                    <td colspan="6" class="px-3 py-2.5 text-right">Total</td>
                                    <td class="px-3 py-2.5 text-right text-rose-700">₹{{ number_format($totalDebit, 2) }}</td>
                                    <td class="px-3 py-2.5 text-right text-emerald-700">₹{{ number_format($totalCredit, 2) }}</td>
                                    <td class="px-3 py-2.5 text-right">₹{{ number_format($netBalance, 2) }}</td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>
        </section>
    </div>
@endsection
