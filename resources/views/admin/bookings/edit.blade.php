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
                        Project: {{ $booking->plot?->project?->name ?? '—' }} | Plot: {{ $booking->plot?->plot_number ?? '—' }} ({{ number_format($area, 2) }} sqft)
                    </p>
                </div>
                <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    ← Back to Ledger
                </a>
            </div>

            <form method="POST" action="{{ route('admin.bookings.edit.update', $booking) }}" class="p-5 space-y-6">
                @csrf
                @method('PUT')

                {{-- Project, Plot (Locked) & Editable Pricing Details --}}
                <div class="space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Plot &amp; Pricing Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Project &amp; Plot</label>
                            <input type="text" readonly value="{{ ($booking->plot?->project?->name ?? '—') . ' — Plot ' . ($booking->plot?->plot_number ?? '—') }}" class="form-control bg-slate-100 text-slate-700">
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
                            <label for="edit-discount" class="block text-xs font-semibold text-slate-700 mb-1.5">Discount on Plot Charge</label>
                            <div class="grid grid-cols-12 gap-2">
                                <div class="col-span-5">
                                    <select id="edit-discount-type" name="discount_type" class="form-control w-full">
                                        <option value="PERCENTAGE" @selected($discType === 'PERCENTAGE')>% (Percent)</option>
                                        <option value="FLAT" @selected($discType === 'FLAT')>₹ (Flat)</option>
                                    </select>
                                </div>
                                <div class="col-span-7">
                                    <input id="edit-discount" type="number" step="0.01" min="0" name="discount_value" value="{{ $discValue }}" class="form-control w-full" placeholder="0">
                                </div>
                            </div>
                            <p id="edit-discount-preview" class="mt-1 text-[11px] text-slate-500">Discount: ₹0.00</p>
                            @error('discount_value')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="edit-total-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Net Total Amount <span class="text-rose-600">*</span></label>
                            <input id="edit-total-amount" type="number" step="0.01" min="1" name="total_amount" value="{{ old('total_amount', $booking->netPayablePrice()) }}" required readonly class="form-control bg-emerald-50 font-bold text-[#034F2F]">
                        </div>

                        <div>
                            <label for="edit-plan" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Plan <span class="text-rose-600">*</span></label>
                            <select id="edit-plan" name="plan_name" required class="form-control">
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan }}" @selected(old('plan_name', $terms['plan_name'] ?? '') === $plan)>{{ $plan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-token-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Amount</label>
                            <input id="edit-token-amount" type="number" step="0.01" min="0" name="booking_amount" value="{{ old('booking_amount', (float) ($booking->token_amount ?? 0)) }}" class="form-control">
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

                {{-- Customer, Sponsor & Nominee Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Customer &amp; Sponsor Details</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="edit-booking-date" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Date <span class="text-rose-600">*</span></label>
                            <input id="edit-booking-date" type="date" name="booking_date" value="{{ old('booking_date', $terms['booking_date'] ?? $booking->created_at?->toDateString()) }}" required class="form-control">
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
                            <label for="edit-sponsor-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor / Associate Id <span class="text-rose-600">*</span></label>
                            <select id="edit-sponsor-id" name="seller_associate_id" required class="form-control">
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}" @selected((int) old('seller_associate_id', $booking->seller_associate_id) === $assoc->id)>
                                        {{ $assoc->associate_code }} — {{ $assoc->user?->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="edit-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Name</label>
                            <input id="edit-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600">
                        </div>

                        <div>
                            <label for="edit-nominee" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Name</label>
                            <input id="edit-nominee" type="text" name="nominee_name" value="{{ old('nominee_name', $terms['nominee_name'] ?? '') }}" class="form-control">
                        </div>

                        <div>
                            <label for="edit-relationship" class="block text-xs font-semibold text-slate-700 mb-1.5">Relationship</label>
                            <input id="edit-relationship" type="text" name="nominee_relationship" value="{{ old('nominee_relationship', $terms['nominee_relationship'] ?? '') }}" class="form-control">
                        </div>

                        <div class="md:col-span-2">
                            <label for="edit-reason" class="block text-xs font-semibold text-slate-700 mb-1.5">Reason for Edit (Audit Log) <span class="text-rose-600">*</span></label>
                            <input id="edit-reason" type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Corrected discount, PLC charges, or customer details" class="form-control">
                            @error('reason')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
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
            const assocMap = @json($assocMap);
            const sponsorSelect = document.getElementById('edit-sponsor-id');
            const sponsorName = document.getElementById('edit-sponsor-name');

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

            function computePlcCharges() {
                const area = parseFloat(areaInput.value || '0');
                const plotRate = parseFloat(rateInput.value || '0');
                const plotAmt = Math.round(area * plotRate * 100) / 100;
                const plcRate = parseFloat((plcRateInput && plcRateInput.value) || '0');
                const chargeType = getSelectedPlcChargeType();

                let plcChg = 0;
                if (chargeType === 'PERCENTAGE') {
                    plcChg = Math.round((plotAmt * plcRate / 100) * 100) / 100;
                } else if (chargeType === 'FIXED') {
                    plcChg = Math.round(plcRate * 100) / 100;
                } else {
                    plcChg = Math.round((area * plcRate) * 100) / 100;
                }
                plcChargesInput.value = plcChg.toFixed(2);
            }

            function recalc() {
                const area = parseFloat(areaInput.value || '0');
                const rate = parseFloat(rateInput.value || '0');
                const plotAmt = Math.round(area * rate * 100) / 100;
                plotAmountInput.value = plotAmt > 0 ? plotAmt.toFixed(2) : '';

                const plcChg = parseFloat(plcChargesInput.value || '0');
                const otherChg = parseFloat(otherChargesInput.value || '0');
                const discType = discountTypeSelect ? discountTypeSelect.value : 'PERCENTAGE';
                const discVal = parseFloat((discountInput && discountInput.value) || '0');

                if (discountInput) {
                    if (discType === 'PERCENTAGE') {
                        discountInput.max = '100';
                    } else {
                        discountInput.removeAttribute('max');
                    }
                }

                const clampedPct = Math.min(100, Math.max(0, discVal));
                const rawDiscAmt = discType === 'PERCENTAGE'
                    ? Math.round((plotAmt * clampedPct / 100) * 100) / 100
                    : Math.round(Math.max(0, discVal) * 100) / 100;
                const discAmt = plotAmt > 0 ? Math.min(plotAmt, rawDiscAmt) : rawDiscAmt;
                const discountedPlotAmt = Math.round(Math.max(0, plotAmt - discAmt) * 100) / 100;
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
                            ? `${plcRate}% of Plot Price`
                            : (ct === 'FIXED' ? `Fixed ${fmtINR(plcRate)}` : `${fmtINR(plcRate)}/sqft × ${area} sqft`);
                        bkPlcBasis.textContent = `PLC (${plcSelect.value}): ${basisText}`;
                    } else {
                        bkPlcBasis.textContent = 'Formula: (Plot Amount − Discount) + PLC + Other Charges';
                    }
                }
            }

            sponsorSelect.addEventListener('change', function () {
                sponsorName.value = assocMap[sponsorSelect.value] || '';
            });
            sponsorName.value = assocMap[sponsorSelect.value] || '';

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

            [plcChargesInput, otherChargesInput, discountInput].filter(Boolean).forEach((el) => {
                el.addEventListener('input', recalc);
            });
            if (discountTypeSelect) {
                discountTypeSelect.addEventListener('change', recalc);
            }

            recalc();
        })();
    </script>
@endsection
