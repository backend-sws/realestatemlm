@extends('layouts.admin')

@section('title', 'Edit Booking — ' . $booking->booking_number)
@section('page-title', 'Edit Booking — ' . $booking->booking_number)

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        @php
            $terms = is_array($booking->payment_terms) ? $booking->payment_terms : [];
            $area = (float) ($booking->plot?->area ?? 0);
            $defaultRate = $terms['rate_per_sqft']
                ?? ($area > 0 ? round(((float) $booking->agreed_price - (float) ($terms['plc_charges'] ?? 0) - (float) ($terms['other_charges'] ?? 0)) / $area, 2) : 0);
            $discType = old('discount_type', $terms['discount_type'] ?? ((float) $booking->discount_amount > 0 ? 'FLAT' : 'PERCENTAGE'));
            $discValue = old('discount_value', $terms['discount_value'] ?? ((float) $booking->discount_amount > 0 ? (float) $booking->discount_amount : 0));

            $selectedProjectId = (int) old('project_id', $booking->plot?->project_id ?? 0);
            $selectedBlockId = (int) old('block_id', $booking->plot?->project_block_id ?? 0);
            $selectedPlotId = (int) old('plot_id', $booking->plot_id ?? 0);
            $initialPaid = old('paid_amount', $firstPayment ? (float) $firstPayment->paid_amount : 0);
            $selectedPayMode = old('payment_mode', $terms['payment_mode'] ?? ($firstPayment?->payment_mode ?? ''));
            $selectedPayDate = old('payment_date', $terms['payment_date'] ?? ($firstPayment?->paid_at?->toDateString() ?? now()->toDateString()));
            $selectedTxnId = old('transaction_id', $terms['transaction_id'] ?? ($firstPayment?->bank_reference ?? ''));
            $selectedBank = old('bank_name', $terms['bank_name'] ?? '');

            $projectData = $projects->mapWithKeys(fn ($p) => [
                $p->id => [
                    'commission_rate' => $p->commission_rate !== null ? (float) $p->commission_rate : null,
                    'blocks' => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
                    'plots' => $p->plots->map(fn ($pl) => [
                        'id' => $pl->id,
                        'block_id' => $pl->project_block_id,
                        'label' => $pl->plot_number . ' (' . number_format((float) $pl->area, 0) . ' sqft)' . ($pl->id === $booking->plot_id ? ' [Current]' : ''),
                        'area' => (float) $pl->area,
                        'rate' => (float) $pl->area > 0 ? round((float) $pl->base_price / (float) $pl->area, 2) : 1200,
                        'commission_rate' => $pl->commission_rate !== null ? (float) $pl->commission_rate : null,
                        'plc_name' => $pl->plcCharge?->name ?? '',
                        'plc_rate' => (float) ($pl->plcCharge?->amount ?? 0),
                        'plc_charge_type' => $pl->plcCharge?->charge_type ?? 'PER_SQFT',
                    ])->values(),
                ],
            ]);
            $leadMap = $leads->mapWithKeys(fn ($l) => [
                $l->id => ['name' => $l->name, 'mobile' => $l->mobile, 'email' => $l->email ?? ''],
            ]);
            $assocMap = $associates->mapWithKeys(fn ($a) => [
                $a->id => $a->user?->name ?? $a->associate_code,
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">
                        Edit Booking — {{ $booking->booking_number }}
                    </h2>
                    <p class="text-[11px] mt-0.5">
                        Update plot, pricing, discount, paid amount, customer, sponsor &amp; payment details
                    </p>
                </div>
                <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    ← Back to Ledger
                </a>
            </div>

            <form method="POST" action="{{ route('admin.bookings.edit.update', $booking) }}" class="p-5 space-y-6">
                @csrf
                @method('PUT')

                {{-- Project, Plot & Pricing Details --}}
                <div class="space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Project &amp; Plot Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="edit-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project <span class="text-rose-600">*</span></label>
                            <select id="edit-project" name="project_id" required class="form-control">
                                <option value="">Select Project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected($selectedProjectId === $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Block Name</label>
                            <select id="edit-block" class="form-control">
                                <option value="">All Blocks</option>
                            </select>
                        </div>

                        <div>
                            <label for="edit-plot" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Plot <span class="text-rose-600">*</span></label>
                            <select id="edit-plot" name="plot_id" required class="form-control">
                                <option value="">Select Plot</option>
                            </select>
                            <p class="mt-1 text-[11px] text-slate-500">Current plot &amp; available plots are shown here.</p>
                            @error('plot_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit-area" class="block text-xs font-semibold text-slate-700 mb-1.5">Landarea (sqft)</label>
                            <input id="edit-area" type="number" step="0.01" readonly value="{{ $area }}" class="form-control bg-slate-100 text-slate-700">
                        </div>

                        <div>
                            <label for="edit-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Amount (per sqft) <span class="text-rose-600">*</span></label>
                            <input id="edit-rate" type="number" step="0.01" min="0" name="rate_per_sqft" value="{{ old('rate_per_sqft', $defaultRate) }}" required class="form-control">
                        </div>

                        <div>
                            <label for="edit-plot-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot Amount</label>
                            <input id="edit-plot-amount" type="number" step="0.01" readonly class="form-control bg-slate-100 font-semibold text-[#034F2F]">
                        </div>

                        <div class="md:col-span-2">
                            <label for="edit-discount" class="block text-xs font-semibold text-slate-700 mb-1.5">Discount on Plot Charge</label>
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-5 sm:col-span-4">
                                    <select id="edit-discount-type" name="discount_type" class="form-control w-full">
                                        <option value="PERCENTAGE" @selected($discType === 'PERCENTAGE')>% (Percent)</option>
                                        <option value="FLAT" @selected($discType === 'FLAT')>₹ (Flat)</option>
                                    </select>
                                </div>
                                <div class="col-span-7 sm:col-span-8">
                                    <input id="edit-discount" type="number" step="0.01" min="0" name="discount_value" value="{{ $discValue }}" class="form-control w-full" placeholder="0">
                                </div>
                            </div>
                            <p id="edit-discount-preview" class="mt-1 text-[11px] text-slate-500">Discount: ₹0.00</p>
                            @error('discount_value')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit-plc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Name</label>
                            <select id="edit-plc-name" name="plc_name" class="form-control">
                                <option value="">Select PLC</option>
                                @foreach ($plcs as $plc)
                                    <option value="{{ $plc->name }}" data-rate="{{ $plc->amount }}" data-charge-type="{{ $plc->charge_type ?? 'PER_SQFT' }}" @selected(old('plc_name', $terms['plc_name'] ?? '') === $plc->name)>
                                        {{ $plc->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-plc-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Rate (Per Sqft / %)</label>
                            <input id="edit-plc-rate" type="number" step="0.01" min="0" name="plc_rate" value="{{ old('plc_rate', $terms['plc_rate'] ?? 0) }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-plc-charges" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Charges</label>
                            <input id="edit-plc-charges" type="number" step="0.01" min="0" name="plc_charges" value="{{ old('plc_charges', $terms['plc_charges'] ?? 0) }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-other-charges" class="block text-xs font-semibold text-slate-700 mb-1.5">Other Charges</label>
                            <input id="edit-other-charges" type="number" step="0.01" min="0" name="other_charges" value="{{ old('other_charges', $terms['other_charges'] ?? 0) }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-total-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Net Total Amount <span class="text-rose-600">*</span></label>
                            <input id="edit-total-amount" type="number" step="0.01" min="1" name="total_amount" value="{{ old('total_amount', $booking->netPayablePrice()) }}" required readonly class="form-control bg-emerald-50 font-bold text-[#034F2F]">
                        </div>

                        <div>
                            <label for="edit-token-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Amount</label>
                            <input id="edit-token-amount" type="number" step="0.01" min="0" name="booking_amount" value="{{ old('booking_amount', (float) ($booking->token_amount ?? 0)) }}" class="form-control">
                            <p class="mt-1 text-[11px] text-slate-500">Agreed token / booking commitment value shown on Booking Report &amp; Receipt.</p>
                        </div>

                        <div>
                            <label for="edit-paid-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Paid Amount {{ $firstPayment ? '(Installment #1)' : '' }}</label>
                            <input id="edit-paid-amount" type="number" step="0.01" min="0" name="paid_amount" value="{{ $initialPaid }}" class="form-control">
                            @if ($totalInstallments > 1)
                                <p class="mt-1 text-[11px] text-slate-500">Total paid across {{ $totalInstallments }} installments: ₹{{ number_format($booking->totalPaidAmount(), 2) }}</p>
                            @endif
                            @error('paid_amount')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Live Price Calculation Breakdown --}}
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-2 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-display font-bold text-[#001935] uppercase tracking-wide">Price Calculation Breakdown</span>
                            <span id="edit-bk-plc-basis" class="text-[11px] font-medium text-slate-500">Formula: (Plot Amount − Discount) + PLC + Other Charges</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 pt-2 border-t border-emerald-200/70">
                            <div>
                                <span class="text-slate-500 block">1. Plot Price (<span id="edit-bk-area-rate">0 × ₹0</span>)</span>
                                <strong id="edit-bk-plot-amount" class="text-slate-800">₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">2. Less: Discount (<span id="edit-bk-disc-label">0%</span>)</span>
                                <strong id="edit-bk-discount-amount" class="text-rose-600">- ₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">3. Discounted Plot Price</span>
                                <strong id="edit-bk-discounted-plot" class="text-[#034F2F]">₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">4. Add: PLC + Other Charges</span>
                                <strong id="edit-bk-extra-charges" class="text-slate-800">+ ₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">5. Net Total Payable</span>
                                <strong id="edit-bk-net-total" class="text-sm font-bold text-[#034F2F]">₹0.00</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Customer, Associate & Nominee Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Customer &amp; Associate Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="edit-booking-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Date <span class="text-rose-600">*</span></label>
                            <input id="edit-booking-date" type="date" name="booking_date" value="{{ old('booking_date', $terms['booking_date'] ?? $booking->created_at?->toDateString()) }}" required class="form-control">
                        </div>

                        <div>
                            <label for="edit-lead-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Customer Id</label>
                            <select id="edit-lead-id" name="customer_lead_id" class="form-control">
                                <option value="">Current / Walk-in Customer</option>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}" @selected((int) old('customer_lead_id', $booking->customer_lead_id) === $lead->id)>
                                        {{ $lead->lead_code }} — {{ $lead->name }} ({{ $lead->mobile }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-customer-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Customer Name <span class="text-rose-600">*</span></label>
                            <input id="edit-customer-name" type="text" name="customer_name" value="{{ old('customer_name', $booking->lead?->name) }}" required class="form-control">
                        </div>

                        <div>
                            <label for="edit-mobile" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile <span class="text-rose-600">*</span></label>
                            <input id="edit-mobile" type="text" name="mobile" value="{{ old('mobile', $booking->lead?->mobile) }}" required class="form-control">
                        </div>

                        <div>
                            <label for="edit-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                            <input id="edit-email" type="email" name="email" value="{{ old('email', $booking->lead?->email) }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-sponsor-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Associate ID <span class="text-rose-600">*</span></label>
                            <select id="edit-sponsor-id" name="seller_associate_id" required class="form-control">
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}" @selected((int) old('seller_associate_id', $booking->seller_associate_id) === $assoc->id)>
                                        {{ $assoc->associate_code }} — {{ $assoc->user?->name }} ({{ number_format($assoc->effectiveCommissionRate($defaultCommissionRate ?? 5.0), 2) }}%)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Associate Name</label>
                            <input id="edit-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600">
                        </div>

                        <div>
                            <label for="edit-commission-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Commission Rate (%)</label>
                            <input id="edit-commission-rate" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ old('commission_rate', number_format($booking->resolvedCommissionRate($defaultCommissionRate ?? 5.0), 2, '.', '')) }}" class="form-control font-semibold text-indigo-700">
                        </div>

                        <div>
                            <label for="edit-nominee" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Name</label>
                            <input id="edit-nominee" type="text" name="nominee_name" value="{{ old('nominee_name', $terms['nominee_name'] ?? '') }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-relationship" class="block text-xs font-semibold text-slate-700 mb-1.5">Relationship</label>
                            <input id="edit-relationship" type="text" name="nominee_relationship" value="{{ old('nominee_relationship', $terms['nominee_relationship'] ?? '') }}" class="form-control">
                        </div>
                    </div>
                </div>

                {{-- Payment Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Payment Details</h3>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label for="edit-pay-mode" class="block text-xs font-semibold text-slate-700 mb-1.5">Payment Mode <span class="text-rose-600">*</span></label>
                            <select id="edit-pay-mode" name="payment_mode" required class="form-control">
                                <option value="">Select Payment Mode</option>
                                @foreach ($paymentModes as $mode)
                                    <option value="{{ $mode }}" @selected($selectedPayMode === $mode)>{{ str_replace('_', ' ', $mode) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-pay-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Payment Date <span class="text-rose-600">*</span></label>
                            <input id="edit-pay-date" type="date" name="payment_date" value="{{ $selectedPayDate }}" required class="form-control">
                        </div>

                        <div>
                            <label for="edit-txn-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Transaction ID</label>
                            <input id="edit-txn-id" type="text" name="transaction_id" value="{{ $selectedTxnId }}" placeholder="UTR / Cheque / Reference No" class="form-control">
                        </div>

                        <div>
                            <label for="edit-bank" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Bank</label>
                            <select id="edit-bank" name="bank_name" class="form-control">
                                <option value="">{{ count($banks) > 0 ? 'Select Company Bank Account' : 'No company bank added' }}</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank }}" @selected($selectedBank === $bank)>{{ $bank }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200">
                    <label for="edit-reason" class="block text-xs font-semibold text-slate-700 mb-1.5">Reason for Edit (Audit Log) <span class="text-rose-600">*</span></label>
                    <input id="edit-reason" type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Corrected discount, paid amount, or customer details" class="form-control">
                    @error('reason')
                        <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Save Changes</button>
                    <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const projectData = @json($projectData);
            const leadMap = @json($leadMap);
            const assocMap = @json($assocMap);
            const initialBlockId = @json($selectedBlockId);
            const initialPlotId = @json($selectedPlotId);

            const leadSelect = document.getElementById('edit-lead-id');
            const customerName = document.getElementById('edit-customer-name');
            const mobileInput = document.getElementById('edit-mobile');
            const emailInput = document.getElementById('edit-email');

            const sponsorSelect = document.getElementById('edit-sponsor-id');
            const sponsorName = document.getElementById('edit-sponsor-name');

            const projectSelect = document.getElementById('edit-project');
            const blockSelect = document.getElementById('edit-block');
            const plotSelect = document.getElementById('edit-plot');

            const areaInput = document.getElementById('edit-area');
            const rateInput = document.getElementById('edit-rate');
            const plotAmountInput = document.getElementById('edit-plot-amount');
            const plcSelect = document.getElementById('edit-plc-name');
            const plcRateInput = document.getElementById('edit-plc-rate');
            const plcChargesInput = document.getElementById('edit-plc-charges');
            const otherChargesInput = document.getElementById('edit-other-charges');
            const discountTypeSelect = document.getElementById('edit-discount-type');
            const discountInput = document.getElementById('edit-discount');
            const discountPreview = document.getElementById('edit-discount-preview');
            const totalAmountInput = document.getElementById('edit-total-amount');

            const bkPlcBasis = document.getElementById('edit-bk-plc-basis');
            const bkAreaRate = document.getElementById('edit-bk-area-rate');
            const bkPlotAmount = document.getElementById('edit-bk-plot-amount');
            const bkDiscLabel = document.getElementById('edit-bk-disc-label');
            const bkDiscountAmount = document.getElementById('edit-bk-discount-amount');
            const bkDiscountedPlot = document.getElementById('edit-bk-discounted-plot');
            const bkExtraCharges = document.getElementById('edit-bk-extra-charges');
            const bkNetTotal = document.getElementById('edit-bk-net-total');

            function fmtINR(val) {
                return '₹' + Number(val || 0).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            function getSelectedPlcChargeType() {
                if (!plcSelect || !plcSelect.value) return 'PER_SQFT';
                const selected = plcSelect.options[plcSelect.selectedIndex];
                return (selected && selected.dataset.chargeType) ? selected.dataset.chargeType : 'PER_SQFT';
            }

            function getDiscountedPlotInfo() {
                const area = parseFloat(areaInput.value || '0');
                const rate = parseFloat(rateInput.value || '0');
                const plotAmt = Math.round(area * rate * 100) / 100;
                const discType = discountTypeSelect ? discountTypeSelect.value : 'PERCENTAGE';
                const discVal = parseFloat((discountInput && discountInput.value) || '0');
                const clampedPct = Math.min(100, Math.max(0, discVal));
                const rawDiscAmt = discType === 'PERCENTAGE'
                    ? Math.round((plotAmt * clampedPct / 100) * 100) / 100
                    : Math.round(Math.max(0, discVal) * 100) / 100;
                const discAmt = plotAmt > 0 ? Math.min(plotAmt, rawDiscAmt) : rawDiscAmt;
                const discountedPlotAmt = Math.round(Math.max(0, plotAmt - discAmt) * 100) / 100;

                return { area, rate, plotAmt, discType, clampedPct, discAmt, discountedPlotAmt };
            }

            function computePlcCharges() {
                const { area, discountedPlotAmt } = getDiscountedPlotInfo();
                const plcRate = parseFloat((plcRateInput && plcRateInput.value) || '0');
                const chargeType = getSelectedPlcChargeType();

                let plcChg = 0;
                if (chargeType === 'PERCENTAGE') {
                    plcChg = Math.round((discountedPlotAmt * plcRate / 100) * 100) / 100;
                } else if (chargeType === 'FIXED') {
                    plcChg = Math.round(plcRate * 100) / 100;
                } else {
                    plcChg = Math.round((area * plcRate) * 100) / 100;
                }
                plcChargesInput.value = plcChg.toFixed(2);
            }

            function recalc() {
                const { area, rate, plotAmt, discType, clampedPct, discAmt, discountedPlotAmt } = getDiscountedPlotInfo();
                plotAmountInput.value = plotAmt > 0 ? plotAmt.toFixed(2) : '';

                const plcChg = parseFloat(plcChargesInput.value || '0');
                const otherChg = parseFloat(otherChargesInput.value || '0');

                if (discountInput) {
                    if (discType === 'PERCENTAGE') {
                        discountInput.max = '100';
                    } else {
                        discountInput.removeAttribute('max');
                    }
                }

                const netTotal = Math.round((discountedPlotAmt + plcChg + otherChg) * 100) / 100;

                if (discountPreview) {
                    discountPreview.textContent = discType === 'PERCENTAGE'
                        ? `Discount on Plot Price: ${fmtINR(discAmt)} (${clampedPct}% of ${fmtINR(plotAmt)})`
                        : `Flat Discount on Plot Price: ${fmtINR(discAmt)}`;
                }

                totalAmountInput.value = netTotal.toFixed(2);

                if (bkAreaRate) bkAreaRate.textContent = `${area} sqft × ${fmtINR(rate)}`;
                if (bkPlotAmount) bkPlotAmount.textContent = fmtINR(plotAmt);
                if (bkDiscLabel) bkDiscLabel.textContent = discType === 'PERCENTAGE' ? `${clampedPct}% on Plot` : 'Flat on Plot';
                if (bkDiscountAmount) bkDiscountAmount.textContent = `- ${fmtINR(discAmt)}`;
                if (bkDiscountedPlot) bkDiscountedPlot.textContent = fmtINR(discountedPlotAmt);
                if (bkExtraCharges) bkExtraCharges.textContent = `+ ${fmtINR(plcChg + otherChg)} (PLC ${fmtINR(plcChg)} + Other ${fmtINR(otherChg)})`;
                if (bkNetTotal) bkNetTotal.textContent = fmtINR(netTotal);
                if (bkPlcBasis) {
                    const plcRate = parseFloat((plcRateInput && plcRateInput.value) || '0');
                    const ct = getSelectedPlcChargeType();
                    if (plcSelect && plcSelect.value) {
                        const basisText = ct === 'PERCENTAGE'
                            ? `${plcRate}% of Discounted Plot (${fmtINR(discountedPlotAmt)})`
                            : (ct === 'FIXED' ? `Fixed ${fmtINR(plcRate)}` : `${fmtINR(plcRate)}/sqft × ${area} sqft`);
                        bkPlcBasis.textContent = `PLC (${plcSelect.value}): ${basisText}`;
                    } else {
                        bkPlcBasis.textContent = 'Formula: (Plot Amount − Discount) + PLC + Other Charges';
                    }
                }
            }

            function populatePlots(preservePlotId) {
                const pid = projectSelect.value;
                const bid = blockSelect.value;
                const entry = projectData[pid] || { blocks: [], plots: [] };
                plotSelect.innerHTML = '<option value="">Select Plot</option>';
                entry.plots
                    .filter((pl) => !bid || String(pl.block_id) === String(bid))
                    .forEach((pl) => {
                        const opt = document.createElement('option');
                        opt.value = pl.id;
                        opt.textContent = pl.label;
                        opt.dataset.area = pl.area;
                        opt.dataset.rate = pl.rate;
                        opt.dataset.plcName = pl.plc_name;
                        opt.dataset.plcRate = pl.plc_rate;
                        opt.dataset.plcChargeType = pl.plc_charge_type;
                        if (preservePlotId && String(pl.id) === String(preservePlotId)) {
                            opt.selected = true;
                        }
                        plotSelect.appendChild(opt);
                    });
            }

            function populateBlocks(preserveBlockId, preservePlotId) {
                const pid = projectSelect.value;
                const entry = projectData[pid] || { blocks: [], plots: [] };
                blockSelect.innerHTML = '<option value="">All Blocks</option>';
                entry.blocks.forEach((b) => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (preserveBlockId && String(b.id) === String(preserveBlockId)) {
                        opt.selected = true;
                    }
                    blockSelect.appendChild(opt);
                });
                populatePlots(preservePlotId);
            }

            if (leadSelect) {
                leadSelect.addEventListener('change', function () {
                    const info = leadMap[leadSelect.value];
                    if (info) {
                        customerName.value = info.name;
                        mobileInput.value = info.mobile;
                        emailInput.value = info.email;
                    }
                });
            }

            sponsorSelect.addEventListener('change', function () {
                sponsorName.value = assocMap[sponsorSelect.value] || '';
            });
            sponsorName.value = assocMap[sponsorSelect.value] || '';

            plotSelect.addEventListener('change', function () {
                const selected = plotSelect.options[plotSelect.selectedIndex];
                if (!selected || !selected.value) return;
                areaInput.value = selected.dataset.area || '0';
                rateInput.value = selected.dataset.rate || '1200';
                const targetPlcName = (selected.dataset.plcName || '').trim().toLowerCase();
                if (targetPlcName !== '') {
                    const matchedOpt = Array.from(plcSelect.options).find(
                        (opt) => opt.value.trim().toLowerCase() === targetPlcName
                    );
                    if (matchedOpt) {
                        plcSelect.value = matchedOpt.value;
                    }
                    plcRateInput.value = selected.dataset.plcRate || '0';
                    computePlcCharges();
                } else {
                    plcSelect.value = '';
                    plcRateInput.value = '0';
                    plcChargesInput.value = '0';
                }
                recalc();
            });

            plcSelect.addEventListener('change', function () {
                const selected = plcSelect.options[plcSelect.selectedIndex];
                if (!plcSelect.value) {
                    plcRateInput.value = '0';
                    plcChargesInput.value = '0';
                } else {
                    plcRateInput.value = parseFloat((selected && selected.dataset.rate) || '0');
                    computePlcCharges();
                }
                recalc();
            });

            if (plcRateInput) {
                plcRateInput.addEventListener('input', function () {
                    computePlcCharges();
                    recalc();
                });
            }

            if (rateInput) {
                rateInput.addEventListener('input', function () {
                    if (getSelectedPlcChargeType() === 'PERCENTAGE' && plcSelect && plcSelect.value) {
                        computePlcCharges();
                    }
                    recalc();
                });
            }

            [plcChargesInput, otherChargesInput].filter(Boolean).forEach((el) => {
                el.addEventListener('input', recalc);
            });
            if (discountInput) {
                discountInput.addEventListener('input', function () {
                    if (getSelectedPlcChargeType() === 'PERCENTAGE' && plcSelect && plcSelect.value) {
                        computePlcCharges();
                    }
                    recalc();
                });
            }
            if (discountTypeSelect) {
                discountTypeSelect.addEventListener('change', function () {
                    if (getSelectedPlcChargeType() === 'PERCENTAGE' && plcSelect && plcSelect.value) {
                        computePlcCharges();
                    }
                    recalc();
                });
            }

            projectSelect.addEventListener('change', function () {
                populateBlocks(null, null);
            });
            blockSelect.addEventListener('change', function () {
                populatePlots(null);
            });

            populateBlocks(initialBlockId, initialPlotId);
            recalc();
        })();
    </script>
@endsection
