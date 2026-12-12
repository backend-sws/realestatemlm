@extends('layouts.admin')

@section('title', 'Generate Closing — ' . config('app.name'))
@section('page-title', 'Generate Closing')
@section('page-subtitle', 'Dashboard › Accounts › Generate Closing')

@section('content')
    <div class="space-y-6">
        @if (! ($livePayoutEnabled ?? false))
            <div class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-xs text-amber-950 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <strong class="font-bold">Live Payouts Disabled:</strong>
                    <span>Company Policy me <em>Live Payouts</em> abhi OFF hai. Closing generate karne se pehle Settings → Policy Settings me <strong>Enable Live Payouts</strong> on karein.</span>
                </div>
                <a href="{{ route('admin.settings.index', ['tab' => 'policy']) }}" class="btn-outline btn-xs">Open Policy Settings</a>
            </div>
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl bg-gradient-to-br from-emerald-600 to-teal-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-emerald-100">Pending Direct Income</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($pendingDirect, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-blue-600 to-indigo-700 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-blue-100">Pending Level Income</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($pendingLevel, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-amber-100">Total Unclosed Pool</p>
                <p class="mt-2 text-2xl font-bold">₹{{ number_format($pendingDirect + $pendingLevel, 2) }}</p>
            </div>
            <div class="rounded-2xl bg-gradient-to-br from-slate-700 to-slate-900 p-5 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-300">Eligible Associates</p>
                <p class="mt-2 text-2xl font-bold">{{ $eligibleAssociates }}</p>
            </div>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="admin-card-header px-6 py-4">
                <h2 class="font-display text-base font-bold text-slate-900">Generate Closing</h2>
                <p class="text-xs text-slate-500 mt-0.5">Select closing period dates to compile eligible approved Direct &amp; Level commissions into a Payout Batch.</p>
            </div>
            <form method="POST" action="{{ route('admin.accounts.closing-generate.store') }}" class="p-6 space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Date *</label>
                        <input type="date" name="from_date" value="{{ old('from_date', $defaultFromDate) }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Date *</label>
                        <input type="date" name="to_date" value="{{ old('to_date', $defaultToDate) }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Closing Remark (Optional)</label>
                        <input type="text" name="notes" value="{{ old('notes') }}" placeholder="e.g., Monthly Closing" class="form-control">
                    </div>
                </div>
                <div class="flex items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.accounts.closing-generate') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>

        <x-ui.table id="accounts-closings-table" caption="Generated Closing Periods">
            <thead>
                <tr>
                    <th scope="col">#</th>
                    <th scope="col">Closing Code</th>
                    <th scope="col">From Date</th>
                    <th scope="col">To Date</th>
                    <th scope="col">Associates</th>
                    <th scope="col">Gross (₹)</th>
                    <th scope="col">Deductions (₹)</th>
                    <th scope="col">Net Payable (₹)</th>
                    <th scope="col">Status</th>
                    <th scope="col">Created By</th>
                    <th scope="col">Payout Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($recentClosings as $idx => $closing)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <th scope="row" class="font-mono font-semibold">{{ $closing->batch_code }}</th>
                        <td>{{ $closing->period_start?->format('d-m-Y') }}</td>
                        <td>{{ $closing->period_end?->format('d-m-Y') }}</td>
                        <td>{{ $closing->lines_count }}</td>
                        <td>₹{{ number_format((float) $closing->total_gross_amount, 2) }}</td>
                        <td>₹{{ number_format((float) $closing->total_deductions, 2) }}</td>
                        <td class="font-bold text-emerald-700">₹{{ number_format((float) $closing->total_payable, 2) }}</td>
                        <td>{{ $closing->status->label() }}</td>
                        <td>{{ $closing->creator?->name ?? 'System' }}</td>
                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if (auth()->user()->canAccess('btn.payout_authorize') && in_array($closing->status, [\App\Enums\PayoutStatus::Draft, \App\Enums\PayoutStatus::PendingApproval], true))
                                    <form method="POST" action="{{ route('admin.payouts.batches.authorize', $closing) }}" class="inline">
                                        @csrf
                                        <input type="hidden" name="reason" value="Authorized payout batch {{ $closing->batch_code }} from Generate Closing">
                                        <button type="submit" class="btn-primary btn-xs">Authorize</button>
                                    </form>
                                @endif
                                @if ($closing->status !== \App\Enums\PayoutStatus::Cancelled)
                                    <a href="{{ route('admin.payouts.index', ['tab' => 'batches', 'batch_id' => $closing->id]) }}" class="btn-secondary btn-xs">
                                        {{ $closing->status === \App\Enums\PayoutStatus::Paid ? 'View Payout' : 'Disburse Payout →' }}
                                    </a>
                                    @if (auth()->user()->canAccess('btn.export'))
                                        <a href="{{ route('admin.payouts.batches.export', $closing) }}" class="btn-outline btn-xs">
                                            Export Excel
                                        </a>
                                    @endif
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11" class="text-center py-8 text-slate-500">No closing periods generated yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </x-ui.table>
    </div>
@endsection
