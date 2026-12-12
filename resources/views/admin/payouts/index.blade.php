@extends('layouts.admin')

@section('title', 'Payout Batches & Reversals — ' . config('app.name'))
@section('page-title', 'Payout Batches, Deductions & Commission Reversals')
@section('page-subtitle', 'Batch reconciliation, TDS & loan deductions, and cancellation adjustments')

@section('content')
    <div class="space-y-5 w-full">
        {{-- Top Sub-Page Tabs --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Payout Workspace">
                <a href="{{ route('admin.payouts.index', ['tab' => 'batches']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'batches' ? 'bg-amber-100 text-amber-950 border border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Payout Batches ({{ $batches->total() }})
                </a>
                <a href="{{ route('admin.payouts.index', ['tab' => 'deductions']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'deductions' ? 'bg-amber-100 text-amber-950 border border-amber-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    TDS Rules &amp; Loans ({{ $deductionRules->count() }})
                </a>
                <a href="{{ route('admin.payouts.index', ['tab' => 'reversals']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'reversals' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Cancellation Reversals
                </a>
            </nav>

            <div class="flex flex-wrap items-center gap-2">
                @if ($activeTab === 'batches' && auth()->user()->canAccess('module.accounts.create'))
                    <button type="button" command="show-modal" commandfor="create-batch-modal" class="btn-primary btn-sm">
                        + Build Payout Batch ({{ $approvedPendingCount }} Approved)
                    </button>
                @elseif ($activeTab === 'deductions' && (auth()->user()->canAccess('module.accounts.create') || auth()->user()->canAccess('module.accounts.edit')))
                    <button type="button" command="show-modal" commandfor="create-rule-modal" class="btn-secondary btn-sm">+ Add TDS / Fee Rule</button>
                    <button type="button" command="show-modal" commandfor="create-loan-modal" class="btn-primary btn-sm">+ Record Loan</button>
                @endif
            </div>
        </div>

        {{-- TAB 1: PAYOUT BATCHES & RECONCILIATION --}}
        @if ($activeTab === 'batches')
            <section class="space-y-4">
                <x-ui.table id="payout-batches-table" :caption="'Payout Batches (' . $batches->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">Batch Code</th>
                            <th scope="col">Period</th>
                            <th scope="col">Lines</th>
                            <th scope="col">Gross (₹)</th>
                            <th scope="col">Deductions (₹)</th>
                            <th scope="col">Payable (₹)</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($batches as $batch)
                            <tr>
                                <th scope="row">{{ $batch->batch_code }}</th>
                                <td data-label="Period" class="text-xs font-mono">{{ $batch->period_start->format('d M Y') }} – {{ $batch->period_end->format('d M Y') }}</td>
                                <td data-label="Lines">{{ $batch->lines_count }}</td>
                                <td data-label="Gross">₹{{ number_format((float) $batch->total_gross_amount, 2) }}</td>
                                <td data-label="Deductions">₹{{ number_format((float) $batch->total_deductions, 2) }}</td>
                                <td data-label="Payable" class="font-bold text-emerald-900">₹{{ number_format((float) $batch->total_payable, 2) }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $batch->status === \App\Enums\PayoutStatus::Paid ? 'bg-emerald-100 text-emerald-900' : ($batch->status === \App\Enums\PayoutStatus::Approved ? 'bg-sky-100 text-sky-900' : 'bg-amber-100 text-amber-900') }}">
                                        {{ $batch->status->label() }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('admin.payouts.index', ['tab' => 'batches', 'batch_id' => $batch->id]) }}" class="btn-secondary btn-sm">
                                            Inspect Lines
                                        </a>
                                        @if (auth()->user()->canAccess('btn.payout_authorize') && in_array($batch->status, [\App\Enums\PayoutStatus::Draft, \App\Enums\PayoutStatus::PendingApproval], true))
                                            <form method="POST" action="{{ route('admin.payouts.batches.authorize', $batch) }}" class="flex items-center gap-1">
                                                @csrf
                                                <input type="hidden" name="redirect_tab" value="batches">
                                                <input type="hidden" name="reason" value="Authorized by Super Admin">
                                                <button type="submit" class="btn-primary btn-sm">Authorize Release</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-500 py-8">No payout batches created yet. Approve commission ledger entries first, then click <strong>+ Build Payout Batch</strong>.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($batches->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                        {{ $batches->appends(['tab' => 'batches'])->links() }}
                    </div>
                @endif
            </section>

            @if ($selectedBatch !== null)
                <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 class="text-base font-bold text-slate-900">Batch Statement Drill-Down — {{ $selectedBatch->batch_code }}</h2>
                            <p class="text-xs text-slate-600">Formula check: Direct + Team + Back/Rev = Total Income; Total Income − (TDS + Proc + Loan) = Payable + Carry Forward.</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="text-xs font-semibold text-slate-600">Status: {{ $selectedBatch->status->label() }}</span>
                            @if (auth()->user()->canAccess('btn.export'))
                                <a href="{{ route('admin.payouts.batches.export', $selectedBatch) }}" class="btn-secondary btn-sm">
                                    Export Excel
                                </a>
                            @endif
                        </div>
                    </div>

                    <x-ui.table id="payout-lines-table" :caption="'Statement Lines (' . $selectedBatch->lines->count() . ' associates)'">
                        <thead>
                            <tr>
                                <th scope="col">Associate</th>
                                <th scope="col">Direct + Team + Back</th>
                                <th scope="col">Total Income (₹)</th>
                                <th scope="col">TDS / Proc / Loan (₹)</th>
                                <th scope="col">Payable / Carry Fwd (₹)</th>
                                <th scope="col">Disbursement</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($selectedBatch->lines as $line)
                                <tr>
                                    <th scope="row">
                                        <div>{{ $line->associate?->associate_code }}</div>
                                        <div class="text-xs font-normal text-slate-500">{{ $line->associate?->user?->name }}</div>
                                    </th>
                                    <td data-label="Components" class="text-xs">
                                        ₹{{ number_format((float) $line->direct_income, 2) }} + ₹{{ number_format((float) $line->team_income, 2) }} + ₹{{ number_format((float) $line->back_forward, 2) }}
                                    </td>
                                    <td data-label="Total" class="font-semibold">₹{{ number_format((float) $line->total_income, 2) }}</td>
                                    <td data-label="Deductions" class="text-xs space-y-0.5">
                                        <div>TDS (Tax): <strong>₹{{ number_format((float) $line->tds_amount, 2) }}</strong></div>
                                        <div>Proc. Fee: <strong>₹{{ number_format((float) $line->processing_charge, 2) }}</strong></div>
                                        <div>Loan / Adv: <strong>₹{{ number_format((float) $line->loan_deduction, 2) }}</strong></div>
                                        @if ($line->paid_status === 'ON_HOLD')
                                            <div class="text-[10px] text-amber-800 italic">Deductions apply once KYC &amp; Bank verified</div>
                                        @endif
                                    </td>
                                    <td data-label="Payable">
                                        <div class="font-bold text-emerald-900">Pay ₹{{ number_format((float) $line->payable_amount, 2) }}</div>
                                        @if ((float) $line->carry_forward !== 0.0)
                                            <div class="text-[11px] font-semibold text-amber-800">Carry Fwd: ₹{{ number_format((float) $line->carry_forward, 2) }}</div>
                                        @endif
                                        @if (! empty($line->remarks))
                                            <div class="mt-1 rounded bg-amber-50 border border-amber-200 px-2 py-0.5 text-[10px] font-medium text-amber-900 leading-snug">
                                                {{ $line->remarks }}
                                            </div>
                                        @endif
                                    </td>
                                    <td data-label="Disbursement">
                                        @if (
                                            auth()->user()->canAccess('module.accounts.approve')
                                            && in_array($selectedBatch->status, [\App\Enums\PayoutStatus::Approved, \App\Enums\PayoutStatus::Processing], true)
                                            && in_array($line->paid_status, ['READY', 'PENDING'], true)
                                            && (float) $line->payable_amount > 0
                                        )
                                            <form method="POST" action="{{ route('admin.payouts.lines.disburse', $line) }}" class="flex flex-wrap items-center gap-1.5">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="redirect_tab" value="batches">
                                                <input type="hidden" name="paid_status" value="PAID">
                                                <select name="payment_mode" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                                    <option value="NEFT_IMPS">NEFT/IMPS</option>
                                                    <option value="RTGS">RTGS</option>
                                                    <option value="CHEQUE">Cheque</option>
                                                </select>
                                                <input type="text" name="bank_reference" required placeholder="UTR / Ref" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-28">
                                                <button type="submit" class="btn-primary btn-sm">Mark Paid</button>
                                            </form>
                                        @else
                                            <span class="text-xs font-semibold text-slate-600">{{ $line->paid_status }} {{ $line->bank_reference ? '(' . $line->bank_reference . ')' : '' }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </x-ui.table>
                </section>
            @endif
        @endif

        {{-- TAB 2: DEDUCTION RULES (TDS / PROCESSING) & ASSOCIATE LOANS --}}
        @if ($activeTab === 'deductions')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Configurable Statutory TDS &amp; Processing Rules</h2>
                    <p class="text-xs text-slate-600">Statutory TDS rules apply only when active; processing fees stay disabled unless enabled in Company Policy Settings.</p>
                </div>

                <x-ui.table id="deduction-rules-table" caption="Configured Deduction Rules">
                    <thead>
                        <tr>
                            <th scope="col">Code</th>
                            <th scope="col">Name</th>
                            <th scope="col">Type</th>
                            <th scope="col">Rate (%)</th>
                            <th scope="col">Threshold (₹)</th>
                            <th scope="col">No-PAN Rate</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($deductionRules as $rule)
                            <tr>
                                <th scope="row">{{ $rule->code }}</th>
                                <td data-label="Name">{{ $rule->name }}</td>
                                <td data-label="Type">{{ $rule->rule_type }}</td>
                                <td data-label="Rate">{{ $rule->rate_percent }}%</td>
                                <td data-label="Threshold">₹{{ number_format((float) $rule->min_threshold_amount, 2) }}</td>
                                <td data-label="No-PAN">{{ $rule->requires_pan ? $rule->higher_rate_without_pan . '%' : 'N/A' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $rule->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $rule->is_active ? 'Active' : 'Disabled' }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if (auth()->user()->canAccess('module.accounts.edit'))
                                            <button type="button" command="show-modal" commandfor="edit-rule-modal-{{ $rule->id }}" class="btn-secondary btn-xs">
                                                Edit
                                            </button>
                                        @endif
                                        @if (auth()->user()->canAccess('module.accounts.delete'))
                                            <form method="POST" action="{{ route('admin.payouts.rules.destroy', $rule) }}" onsubmit="return confirm('Delete rule {{ $rule->code }}?');" class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn-danger btn-xs">Delete</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-slate-500 py-6">No statutory deduction rules configured yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <div class="pt-4 border-t border-slate-100">
                    <h3 class="text-sm font-bold text-slate-900 mb-3">Contractual Associate Loans &amp; Advances</h3>
                    <x-ui.table id="associate-loans-table" :caption="'Recorded Loans (' . $loans->total() . ')'">
                        <thead>
                            <tr>
                                <th scope="col">Loan Code</th>
                                <th scope="col">Associate</th>
                                <th scope="col">Principal (₹)</th>
                                <th scope="col">Balance (₹)</th>
                                <th scope="col">Installment (₹)</th>
                                <th scope="col">Consent Ref</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($loans as $loan)
                                <tr>
                                    <th scope="row">{{ $loan->loan_code }}</th>
                                    <td data-label="Associate">{{ $loan->associate?->associate_code }} — {{ $loan->associate?->user?->name }}</td>
                                    <td data-label="Principal">₹{{ number_format((float) $loan->principal_amount, 2) }}</td>
                                    <td data-label="Balance" class="font-bold">₹{{ number_format((float) $loan->balance_amount, 2) }}</td>
                                    <td data-label="Installment">₹{{ number_format((float) $loan->installment_amount, 2) }}</td>
                                    <td data-label="Consent" class="font-mono text-xs">{{ $loan->consent_reference }}</td>
                                    <td data-label="Status">{{ $loan->status }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-slate-500 py-6">No associate loans recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>
                </div>
            </section>
        @endif

        {{-- TAB 3: COMMISSION & BUSINESS REVERSALS (A14) --}}
        @if ($activeTab === 'reversals')
            <section class="rounded-2xl border border-rose-200 bg-white p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Commission &amp; Business Volume Reversal</h2>
                    <p class="text-xs text-slate-600">Posts negative adjustment entries across Business Volume &amp; Commission Ledgers while preserving original records.</p>
                </div>

                @if (auth()->user()->canAccess('btn.reverse'))
                    <form method="POST" action="{{ route('admin.payouts.reversals.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end rounded-xl border border-rose-200 bg-rose-50/40 p-4">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="reversals">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Booking With Commissions *</label>
                            <select name="booking_id" class="form-control" required>
                                @foreach ($reversibleBookings as $rb)
                                    <option value="{{ $rb->id }}">{{ $rb->booking_number }} — {{ $rb->plot?->plot_number }} ({{ $rb->seller?->associate_code }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Reversal Ratio (0.01 – 1.00)</label>
                            <input name="reversal_ratio" type="number" step="0.01" min="0.01" max="1" value="1.00" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mandatory Audit Reason *</label>
                            <input name="reason" type="text" required placeholder="Registry dispute / customer refund" class="form-control">
                        </div>
                        <button type="submit" class="rounded-xl bg-rose-700 px-5 py-2.5 text-xs font-bold text-white hover:bg-rose-800 cursor-pointer min-h-[44px]">
                            Post Negative Reversal
                        </button>
                    </form>
                @endif
            </section>
        @endif

        {{-- Modals --}}
        @if (auth()->user()->canAccess('module.accounts.create') || auth()->user()->canAccess('module.accounts.edit'))
            <x-ui.modal id="create-batch-modal" title="Generate Payout Batch">
                <form method="POST" action="{{ route('admin.payouts.batches.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_tab" value="batches">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Period Start *</label>
                            <input name="period_start" type="date" value="{{ now()->startOfMonth()->toDateString() }}" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Period End *</label>
                            <input name="period_end" type="date" value="{{ now()->toDateString() }}" required class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Batch Notes</label>
                            <input name="notes" type="text" placeholder="Monthly commission cycle" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Create Draft Batch</button>
                    </div>
                </form>
            </x-ui.modal>

            <x-ui.modal id="create-rule-modal" title="Save Statutory Deduction Rule">
                <form method="POST" action="{{ route('admin.payouts.rules.save') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_tab" value="deductions">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Code *</label>
                            <input name="code" type="text" required placeholder="TDS_194H" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Name *</label>
                            <input name="name" type="text" required placeholder="Section 194H TDS" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Type *</label>
                            <select name="rule_type" class="form-control" required>
                                <option value="TDS">TDS</option>
                                <option value="PROCESSING">PROCESSING (Super Admin)</option>
                                <option value="OTHER">OTHER</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rate (%) *</label>
                            <input name="rate_percent" type="number" step="0.01" required placeholder="5.00" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Min Threshold (₹)</label>
                            <input name="min_threshold_amount" type="number" step="0.01" value="0" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">No-PAN Rate (%)</label>
                            <input name="higher_rate_without_pan" type="number" step="0.01" value="20" class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Audit Reason *</label>
                            <input name="reason" type="text" required placeholder="CA confirmation for TDS rule" class="form-control">
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-4">
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="requires_pan" value="1" checked class="h-4 w-4 accent-emerald-800"> Requires PAN
                        </label>
                        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="is_active" value="1" checked class="h-4 w-4 accent-emerald-800"> Activate Rule
                        </label>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Save Rule</button>
                    </div>
                </form>
            </x-ui.modal>

            @foreach ($deductionRules as $rule)
                <x-ui.modal :id="'edit-rule-modal-' . $rule->id" :title="'Edit Rule — ' . $rule->code">
                    <form method="POST" action="{{ route('admin.payouts.rules.save') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="redirect_tab" value="deductions">
                        <input type="hidden" name="code" value="{{ $rule->code }}">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Code</label>
                                <input type="text" value="{{ $rule->code }}" disabled class="form-control bg-slate-100 text-slate-600">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rule Name *</label>
                                <input name="name" type="text" value="{{ $rule->name }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Type *</label>
                                <select name="rule_type" class="form-control" required>
                                    <option value="TDS" @selected($rule->rule_type === 'TDS')>TDS</option>
                                    <option value="PROCESSING" @selected($rule->rule_type === 'PROCESSING')>PROCESSING (Super Admin)</option>
                                    <option value="OTHER" @selected($rule->rule_type === 'OTHER')>OTHER</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Rate (%) *</label>
                                <input name="rate_percent" type="number" step="0.01" value="{{ $rule->rate_percent }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Min Threshold (₹)</label>
                                <input name="min_threshold_amount" type="number" step="0.01" value="{{ $rule->min_threshold_amount }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">No-PAN Rate (%)</label>
                                <input name="higher_rate_without_pan" type="number" step="0.01" value="{{ $rule->higher_rate_without_pan }}" class="form-control">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Audit Reason *</label>
                                <input name="reason" type="text" required placeholder="Reason for rule update" class="form-control">
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-4">
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input type="checkbox" name="requires_pan" value="1" @checked($rule->requires_pan) class="h-4 w-4 accent-emerald-800"> Requires PAN
                            </label>
                            <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                                <input type="checkbox" name="is_active" value="1" @checked($rule->is_active) class="h-4 w-4 accent-emerald-800"> Active
                            </label>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Update Rule</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach

            <x-ui.modal id="create-loan-modal" title="Record Contractual Associate Loan">
                <form method="POST" action="{{ route('admin.payouts.loans.store') }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="redirect_tab" value="deductions">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Associate *</label>
                            <select name="associate_id" class="form-control" required>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}">{{ $assoc->associate_code }} — {{ $assoc->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Principal Amount (₹) *</label>
                            <input name="principal_amount" type="number" step="0.01" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Per-Payout Installment (₹) *</label>
                            <input name="installment_amount" type="number" step="0.01" required class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Written Consent Document Reference *</label>
                            <input name="consent_reference" type="text" required placeholder="Signed Agreement #2026-LN-01" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Record Loan</button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    </div>
@endsection
