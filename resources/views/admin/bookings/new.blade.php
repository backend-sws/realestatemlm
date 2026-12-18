@extends('layouts.admin')

@section('title', 'Flexi Booking — Booking')
@section('page-title', 'Booking — Flexi Plan Booking')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        @php
            $projectData = $projects->mapWithKeys(fn ($p) => [
                $p->id => [
                    'commission_rate' => $p->commission_rate !== null ? (float) $p->commission_rate : null,
                    'blocks' => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
                    'plots' => $p->plots->map(fn ($pl) => [
                        'id' => $pl->id,
                        'block_id' => $pl->project_block_id,
                        'label' => $pl->plot_number . ' (' . number_format((float) $pl->area, 0) . ' sqft)',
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
            $assocRateMap = $associates->mapWithKeys(fn ($a) => [
                $a->id => $a->effectiveCommissionRate($defaultCommissionRate ?? 5.0),
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Flexi Plan Booking</h2>
                    <p class="text-[11px] mt-0.5">Select project, plot &amp; pricing details first, then customer, associate &amp; payment details</p>
                </div>
                <a href="{{ route('admin.bookings.report') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    Booking Report →
                </a>
            </div>

            <form method="POST" action="{{ route('admin.bookings.new.store') }}" class="p-5 space-y-6">
                @csrf

                {{-- Project, Plot & Auto-filled Pricing Details --}}
                <div class="space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Project &amp; Plot Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="booking-project" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Project <span class="text-rose-600">*</span></label>
                            <select id="booking-project" name="project_id" required class="form-control">
                                <option value="">Select Project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" @selected((int) old('project_id') === $project->id)>{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-block" class="block text-xs font-semibold text-slate-700 mb-1.5">Block Name</label>
                            <select id="booking-block" class="form-control">
                                <option value="">All Blocks</option>
                            </select>
                        </div>

                        <div>
                            <label for="booking-plot" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Plot : <span class="text-rose-600">*</span></label>
                            <select id="booking-plot" name="plot_id" required class="form-control">
                                <option value="">Select Plot</option>
                            </select>
                            <p class="mt-1 text-[11px] text-slate-500">Note: Only <strong>Available</strong> plots appear here (Booked, Held, and Sold plots are excluded).</p>
                            @error('plot_id')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-area" class="block text-xs font-semibold text-slate-700 mb-1.5">Landarea (sqft)</label>
                            <input id="booking-area" type="number" step="0.01" readonly class="form-control bg-slate-100 text-slate-700">
                        </div>

                        <div>
                            <label for="booking-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Amount (per sqft) <span class="text-rose-600">*</span></label>
                            <input id="booking-rate" type="number" step="0.01" min="0" name="rate_per_sqft" value="{{ old('rate_per_sqft', '1200') }}" required class="form-control">
                        </div>

                        <div>
                            <label for="booking-plot-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Plot Amount</label>
                            <input id="booking-plot-amount" type="number" step="0.01" readonly class="form-control bg-slate-100 font-semibold text-[#034F2F]">
                        </div>

                        <div class="md:col-span-2">
                            <label for="booking-discount" class="block text-xs font-semibold text-slate-700 mb-1.5">Discount on Plot Charge</label>
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-5 sm:col-span-4">
                                    <select id="booking-discount-type" name="discount_type" class="form-control w-full">
                                        <option value="PERCENTAGE" @selected(old('discount_type', 'PERCENTAGE') === 'PERCENTAGE')>% (Percent)</option>
                                        <option value="FLAT" @selected(old('discount_type') === 'FLAT')>₹ (Flat)</option>
                                    </select>
                                </div>
                                <div class="col-span-7 sm:col-span-8">
                                    <input id="booking-discount" type="number" step="0.01" min="0" name="discount_value" value="{{ old('discount_value', old('discount_amount', '0')) }}" class="form-control w-full" placeholder="0">
                                </div>
                            </div>
                            <p id="booking-discount-preview" class="mt-1 text-[11px] text-slate-500">Discount: ₹0.00</p>
                            @error('discount_value')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                            @error('discount_amount')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-plc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Name</label>
                            <select id="booking-plc-name" name="plc_name" class="form-control">
                                <option value="">Select PLC</option>
                                @foreach ($plcs as $plc)
                                    <option value="{{ $plc->name }}" data-rate="{{ $plc->amount }}" data-charge-type="{{ $plc->charge_type ?? 'PER_SQFT' }}" @selected(old('plc_name') === $plc->name)>{{ $plc->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-plc-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Rate (Per Sqft / %)</label>
                            <input id="booking-plc-rate" type="number" step="0.01" min="0" name="plc_rate" value="{{ old('plc_rate', '0') }}" class="form-control">
                        </div>

                        <div>
                            <label for="booking-plc-charges" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Charges</label>
                            <input id="booking-plc-charges" type="number" step="0.01" min="0" name="plc_charges" value="{{ old('plc_charges', '0') }}" class="form-control">
                        </div>

                        <div>
                            <label for="booking-other-charges" class="block text-xs font-semibold text-slate-700 mb-1.5">Other Charges</label>
                            <input id="booking-other-charges" type="number" step="0.01" min="0" name="other_charges" value="{{ old('other_charges', '0') }}" class="form-control">
                        </div>

                        <div>
                            <label for="booking-total-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Net Total Amount <span class="text-rose-600">*</span></label>
                            <input id="booking-total-amount" type="number" step="0.01" min="1" name="total_amount" value="{{ old('total_amount') }}" required readonly class="form-control bg-emerald-50 font-bold text-[#034F2F]">
                        </div>

                        <div>
                            <label for="booking-token-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Amount <span class="text-rose-600">*</span></label>
                            <input id="booking-token-amount" type="number" step="0.01" min="0" name="booking_amount" value="{{ old('booking_amount') }}" required placeholder="e.g. 50000" class="form-control">
                            <p class="mt-1 text-[11px] text-slate-500">Agreed token / booking commitment value shown on Booking Report &amp; Receipt.</p>
                            @error('booking_amount')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-paid-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Paid Amount <span class="text-rose-600">*</span></label>
                            <input id="booking-paid-amount" type="number" step="0.01" min="0" name="paid_amount" value="{{ old('paid_amount') }}" required placeholder="e.g. 50000" class="form-control">
                            @error('paid_amount')
                                <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    {{-- Live Price Calculation Breakdown --}}
                    <div id="booking-price-breakdown" class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4 space-y-2 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-display font-bold text-[#001935] uppercase tracking-wide">Price Calculation Breakdown</span>
                            <span id="bk-plc-basis" class="text-[11px] font-medium text-slate-500">Formula: (Plot Amount − Discount) + PLC + Other Charges</span>
                        </div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 pt-2 border-t border-emerald-200/70">
                            <div>
                                <span class="text-slate-500 block">1. Plot Price (<span id="bk-area-rate">0 × ₹0</span>)</span>
                                <strong id="bk-plot-amount" class="text-slate-800">₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">2. Less: Discount (<span id="bk-disc-label">0%</span>)</span>
                                <strong id="bk-discount-amount" class="text-rose-600">- ₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">3. Discounted Plot Price</span>
                                <strong id="bk-discounted-plot" class="text-[#034F2F]">₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">4. Add: PLC + Other Charges</span>
                                <strong id="bk-extra-charges" class="text-slate-800">+ ₹0.00</strong>
                            </div>
                            <div>
                                <span class="text-slate-500 block">5. Net Total Payable</span>
                                <strong id="bk-net-total" class="text-sm font-bold text-[#034F2F]">₹0.00</strong>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Customer, Associate & Nominee Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Customer &amp; Associate Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="booking-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Date <span class="text-rose-600">*</span></label>
                            <input id="booking-date" type="date" name="booking_date" value="{{ old('booking_date', now()->toDateString()) }}" required class="form-control">
                        </div>

                        <div>
                            <label for="booking-lead-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Customer Id <span class="text-slate-400 font-normal">(optional existing lead)</span></label>
                            <select id="booking-lead-id" name="customer_lead_id" class="form-control">
                                <option value="">New / Walk-in Customer</option>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}" @selected((int) old('customer_lead_id') === $lead->id)>
                                        {{ $lead->lead_code }} — {{ $lead->name }} ({{ $lead->mobile }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-customer-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Customer Name <span class="text-rose-600">*</span></label>
                            <input id="booking-customer-name" type="text" name="customer_name" value="{{ old('customer_name') }}" required placeholder="Enter customer full name" class="form-control">
                            @error('customer_name')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-mobile" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile <span class="text-rose-600">*</span></label>
                            <input id="booking-mobile" type="text" name="mobile" value="{{ old('mobile') }}" required placeholder="+91 9876543210" class="form-control">
                        </div>

                        <div>
                            <label for="booking-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email</label>
                            <input id="booking-email" type="email" name="email" value="{{ old('email') }}" placeholder="customer@example.com" class="form-control">
                        </div>

                        <div>
                            <label for="booking-sponsor-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Associate ID <span class="text-rose-600">*</span></label>
                            <select id="booking-sponsor-id" name="seller_associate_id" required class="form-control">
                                <option value="">Select Associate</option>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}" @selected((int) old('seller_associate_id') === $assoc->id)>
                                        {{ $assoc->associate_code }} — {{ $assoc->user?->name }} ({{ number_format($assoc->effectiveCommissionRate($defaultCommissionRate ?? 5.0), 2) }}%)
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Associate Name</label>
                            <input id="booking-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600" placeholder="Auto-filled from Associate">
                        </div>

                        <div>
                            <label for="booking-commission-rate" class="block text-xs font-semibold text-slate-700 mb-1.5">Commission Rate (%)</label>
                            <input id="booking-commission-rate" type="number" step="0.01" min="0" max="100" name="commission_rate" value="{{ old('commission_rate') }}" placeholder="Auto-resolved from Plot / Project / Associate" class="form-control font-semibold text-indigo-700">
                            <p class="mt-0.5 text-[10px] text-slate-500">Snapshot % locked onto this booking (Priority: Plot → Project → Associate → Default).</p>
                        </div>

                        <div>
                            <label for="booking-nominee" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Name</label>
                            <input id="booking-nominee" type="text" name="nominee_name" value="{{ old('nominee_name') }}" class="form-control">
                        </div>

                        <div>
                            <label for="booking-relationship" class="block text-xs font-semibold text-slate-700 mb-1.5">Relationship</label>
                            <input id="booking-relationship" type="text" name="nominee_relationship" value="{{ old('nominee_relationship') }}" placeholder="e.g. Spouse, Son, Father" class="form-control">
                        </div>
                    </div>
                </div>

                {{-- Payment Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Payment Details</h3>
                    <div class="grid gap-4 md:grid-cols-4">
                        <div>
                            <label for="booking-pay-mode" class="block text-xs font-semibold text-slate-700 mb-1.5">Payment Mode <span class="text-rose-600">*</span></label>
                            <select id="booking-pay-mode" name="payment_mode" required class="form-control">
                                <option value="">Select Payment Mode</option>
                                @foreach ($paymentModes as $mode)
                                    <option value="{{ $mode }}" @selected(old('payment_mode') === $mode)>{{ str_replace('_', ' ', $mode) }}</option>
                                @endforeach
                            </select>
                            @error('payment_mode')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-pay-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Payment Date <span class="text-rose-600">*</span></label>
                            <input id="booking-pay-date" type="date" name="payment_date" value="{{ old('payment_date', now()->toDateString()) }}" required class="form-control">
                            @error('payment_date')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="booking-txn-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Transaction ID</label>
                            <input id="booking-txn-id" type="text" name="transaction_id" value="{{ old('transaction_id') }}" placeholder="UTR / Cheque / Reference No" class="form-control">
                        </div>

                        <div>
                            <label for="booking-bank" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Bank</label>
                            <select id="booking-bank" name="bank_name" class="form-control">
                                <option value="">{{ count($banks) > 0 ? 'Select Company Bank Account' : 'No company bank added (add in Master & Policy)' }}</option>
                                @foreach ($banks as $bank)
                                    <option value="{{ $bank }}" @selected(old('bank_name') === $bank)>{{ $bank }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.bookings.new') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const projectData = @json($projectData);
            const leadMap = @json($leadMap);
            const assocMap = @json($assocMap);
            const assocRateMap = @json($assocRateMap);
            const defaultCommissionRate = @json((float) ($defaultCommissionRate ?? 5.0));

            const leadSelect = document.getElementById('booking-lead-id');
            const customerName = document.getElementById('booking-customer-name');
            const mobileInput = document.getElementById('booking-mobile');
            const emailInput = document.getElementById('booking-email');

            const sponsorSelect = document.getElementById('booking-sponsor-id');
            const sponsorName = document.getElementById('booking-sponsor-name');
            const commRateInput = document.getElementById('booking-commission-rate');
            let commRateManual = commRateInput && commRateInput.value.trim() !== '';
            if (commRateInput) {
                commRateInput.addEventListener('input', function () {
                    commRateManual = commRateInput.value.trim() !== '';
                });
            }

            function syncResolvedCommissionRate() {
                if (!commRateInput || commRateManual) return;
                const selectedPlot = plotSelect.options[plotSelect.selectedIndex];
                const plotRate = selectedPlot && selectedPlot.dataset.commissionRate !== '' && selectedPlot.dataset.commissionRate !== undefined
                    ? parseFloat(selectedPlot.dataset.commissionRate)
                    : null;
                const projEntry = projectData[projectSelect.value];
                const projRate = projEntry && projEntry.commission_rate !== null && projEntry.commission_rate !== undefined
                    ? parseFloat(projEntry.commission_rate)
                    : null;
                const assocRate = assocRateMap[sponsorSelect.value] !== undefined
                    ? parseFloat(assocRateMap[sponsorSelect.value])
                    : null;
                const resolved = plotRate ?? projRate ?? assocRate ?? defaultCommissionRate;
                commRateInput.value = Number(resolved).toFixed(2);
            }

            const projectSelect = document.getElementById('booking-project');
            const blockSelect = document.getElementById('booking-block');
            const plotSelect = document.getElementById('booking-plot');

            const areaInput = document.getElementById('booking-area');
            const rateInput = document.getElementById('booking-rate');
            const plotAmountInput = document.getElementById('booking-plot-amount');
            const plcSelect = document.getElementById('booking-plc-name');
            const plcRateInput = document.getElementById('booking-plc-rate');
            const plcChargesInput = document.getElementById('booking-plc-charges');
            const otherChargesInput = document.getElementById('booking-other-charges');
            const discountTypeSelect = document.getElementById('booking-discount-type');
            const discountInput = document.getElementById('booking-discount');
            const discountPreview = document.getElementById('booking-discount-preview');
            const totalAmountInput = document.getElementById('booking-total-amount');

            const bkPlcBasis = document.getElementById('bk-plc-basis');
            const bkAreaRate = document.getElementById('bk-area-rate');
            const bkPlotAmount = document.getElementById('bk-plot-amount');
            const bkDiscLabel = document.getElementById('bk-disc-label');
            const bkDiscountAmount = document.getElementById('bk-discount-amount');
            const bkDiscountedPlot = document.getElementById('bk-discounted-plot');
            const bkExtraCharges = document.getElementById('bk-extra-charges');
            const bkNetTotal = document.getElementById('bk-net-total');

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
                if (!plcSelect || !plcSelect.value) {
                    const manualRate = parseFloat((plcRateInput && plcRateInput.value) || '0');
                    if (manualRate <= 0) {
                        plcChargesInput.value = '0';
                        return;
                    }
                }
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

            leadSelect.addEventListener('change', function () {
                const info = leadMap[leadSelect.value];
                if (info) {
                    customerName.value = info.name;
                    mobileInput.value = info.mobile;
                    emailInput.value = info.email;
                }
            });

            sponsorSelect.addEventListener('change', function () {
                sponsorName.value = assocMap[sponsorSelect.value] || '';
                syncResolvedCommissionRate();
            });
            sponsorName.value = assocMap[sponsorSelect.value] || '';

            function populatePlots() {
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
                        opt.dataset.commissionRate = pl.commission_rate ?? '';
                        opt.dataset.plcName = pl.plc_name;
                        opt.dataset.plcRate = pl.plc_rate;
                        opt.dataset.plcChargeType = pl.plc_charge_type;
                        plotSelect.appendChild(opt);
                    });
            }

            function populateBlocks() {
                const pid = projectSelect.value;
                const entry = projectData[pid] || { blocks: [], plots: [] };
                blockSelect.innerHTML = '<option value="">All Blocks</option>';
                entry.blocks.forEach((b) => {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    blockSelect.appendChild(opt);
                });
                populatePlots();
            }

            plotSelect.addEventListener('change', function () {
                const selected = plotSelect.options[plotSelect.selectedIndex];
                if (!selected || !selected.value) return;
                areaInput.value = selected.dataset.area || '0';
                rateInput.value = selected.dataset.rate || '1200';
                syncResolvedCommissionRate();
                const targetPlcName = (selected.dataset.plcName || '').trim().toLowerCase();
                if (targetPlcName !== '') {
                    const matchedOpt = Array.from(plcSelect.options).find(
                        (opt) => opt.value.trim().toLowerCase() === targetPlcName
                    );
                    if (matchedOpt) {
                        plcSelect.value = matchedOpt.value;
                    } else {
                        const fallbackOpt = document.createElement('option');
                        fallbackOpt.value = selected.dataset.plcName;
                        fallbackOpt.textContent = selected.dataset.plcName;
                        fallbackOpt.dataset.rate = selected.dataset.plcRate || '0';
                        fallbackOpt.dataset.chargeType = selected.dataset.plcChargeType || 'PER_SQFT';
                        plcSelect.appendChild(fallbackOpt);
                        plcSelect.value = fallbackOpt.value;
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
                    const rate = parseFloat((selected && selected.dataset.rate) || '0');
                    plcRateInput.value = rate;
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

            projectSelect.addEventListener('change', populateBlocks);
            blockSelect.addEventListener('change', populatePlots);
            populateBlocks();
        })();
    </script>
@endsection
