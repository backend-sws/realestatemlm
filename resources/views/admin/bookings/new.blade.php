@extends('layouts.admin')

@section('title', 'Flexi Booking — Booking')
@section('page-title', 'Booking — Flexi Plan Booking')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        @php
            $projectData = $projects->mapWithKeys(fn ($p) => [
                $p->id => [
                    'blocks' => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
                    'plots' => $p->plots->map(fn ($pl) => [
                        'id' => $pl->id,
                        'block_id' => $pl->project_block_id,
                        'label' => $pl->plot_number . ' (' . number_format((float) $pl->area, 0) . ' sqft)',
                        'area' => (float) $pl->area,
                        'rate' => (float) $pl->area > 0 ? round((float) $pl->base_price / (float) $pl->area, 2) : 1200,
                        'plc_name' => $pl->plcCharge?->name ?? '',
                        'plc_rate' => (float) ($pl->plcCharge?->amount ?? 0),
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
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Flexi Plan Booking</h2>
                    <p class="text-[11px] mt-0.5">Select project, plot &amp; pricing details first, then customer, sponsor &amp; payment details</p>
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

                        <div>
                            <label for="booking-plc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Name</label>
                            <select id="booking-plc-name" name="plc_name" class="form-control">
                                <option value="">Select PLC</option>
                                @foreach ($plcs as $plc)
                                    <option value="{{ $plc->name }}" data-rate="{{ $plc->amount }}" @selected(old('plc_name') === $plc->name)>{{ $plc->name }}</option>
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
                            <label for="booking-total-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Total Amount <span class="text-rose-600">*</span></label>
                            <input id="booking-total-amount" type="number" step="0.01" min="1" name="total_amount" value="{{ old('total_amount') }}" required readonly class="form-control bg-emerald-50 font-bold text-[#034F2F]">
                        </div>

                        <div>
                            <label for="booking-plan" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Plan : <span class="text-rose-600">*</span></label>
                            <select id="booking-plan" name="plan_name" required class="form-control">
                                @foreach ($plans as $plan)
                                    <option value="{{ $plan }}" @selected(old('plan_name') === $plan)>{{ $plan }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-token-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Booking Amount</label>
                            <input id="booking-token-amount" type="number" step="0.01" min="0" name="booking_amount" value="{{ old('booking_amount', '0') }}" class="form-control">
                            <p class="mt-1 text-[11px] text-slate-500">Agreed token / booking commitment value shown on Booking Report &amp; Receipt.</p>
                        </div>

                        <div>
                            <label for="booking-paid-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">Paid Amount</label>
                            <input id="booking-paid-amount" type="number" step="0.01" min="0" name="paid_amount" value="{{ old('paid_amount', '0') }}" class="form-control">
                        </div>
                    </div>
                </div>

                {{-- Customer, Sponsor & Nominee Details --}}
                <div class="pt-4 border-t border-slate-200 space-y-4">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Customer &amp; Sponsor Details</h3>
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
                            <label for="booking-sponsor-id" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor / Associate Id <span class="text-rose-600">*</span></label>
                            <select id="booking-sponsor-id" name="seller_associate_id" required class="form-control">
                                <option value="">Select Sponsor</option>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}" @selected((int) old('seller_associate_id') === $assoc->id)>
                                        {{ $assoc->associate_code }} — {{ $assoc->user?->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="booking-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Name</label>
                            <input id="booking-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600" placeholder="Auto-filled from Sponsor">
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
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="booking-pay-mode" class="block text-xs font-semibold text-slate-700 mb-1.5">Payment Mode</label>
                            <select id="booking-pay-mode" name="payment_mode" class="form-control">
                                <option value="">Select</option>
                                @foreach ($paymentModes as $mode)
                                    <option value="{{ $mode }}" @selected(old('payment_mode') === $mode)>{{ str_replace('_', ' ', $mode) }}</option>
                                @endforeach
                            </select>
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

            const leadSelect = document.getElementById('booking-lead-id');
            const customerName = document.getElementById('booking-customer-name');
            const mobileInput = document.getElementById('booking-mobile');
            const emailInput = document.getElementById('booking-email');

            const sponsorSelect = document.getElementById('booking-sponsor-id');
            const sponsorName = document.getElementById('booking-sponsor-name');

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
            const totalAmountInput = document.getElementById('booking-total-amount');

            function recalc() {
                const area = parseFloat(areaInput.value || '0');
                const rate = parseFloat(rateInput.value || '0');
                const plotAmt = Math.round(area * rate * 100) / 100;
                plotAmountInput.value = plotAmt > 0 ? plotAmt.toFixed(2) : '';
                const plcChg = parseFloat(plcChargesInput.value || '0');
                const otherChg = parseFloat(otherChargesInput.value || '0');
                totalAmountInput.value = (plotAmt + plcChg + otherChg).toFixed(2);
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
                        opt.dataset.plcName = pl.plc_name;
                        opt.dataset.plcRate = pl.plc_rate;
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
                if (selected.dataset.plcName) {
                    plcSelect.value = selected.dataset.plcName;
                    plcRateInput.value = selected.dataset.plcRate || '0';
                }
                recalc();
            });

            plcSelect.addEventListener('change', function () {
                const selected = plcSelect.options[plcSelect.selectedIndex];
                const rate = parseFloat((selected && selected.dataset.rate) || '0');
                plcRateInput.value = rate;
                const area = parseFloat(areaInput.value || '0');
                plcChargesInput.value = Math.round(area * rate * 100) / 100;
                recalc();
            });

            [rateInput, plcChargesInput, otherChargesInput].forEach((el) => {
                el.addEventListener('input', recalc);
            });

            projectSelect.addEventListener('change', populateBlocks);
            blockSelect.addEventListener('change', populatePlots);
            populateBlocks();
        })();
    </script>
@endsection
