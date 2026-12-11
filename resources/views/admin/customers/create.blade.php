@extends('layouts.admin')

@section('title', 'Add Customer — Customer Management')
@section('page-title', 'Customer Management — Add Customer')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.customers._nav')

        @php
            $sponsorMap = $sponsors->mapWithKeys(fn ($sp) => [
                strtoupper($sp->associate_code) => $sp->user?->name ?? $sp->associate_code,
                strtoupper((string) $sp->referral_code) => $sp->user?->name ?? $sp->associate_code,
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Add Customer</h2>
                    <p class="text-[11px] mt-0.5">Create a customer account with sponsor attribution, address, PAN, photo &amp; nominee details</p>
                </div>
                <a href="{{ route('admin.customers.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    Customer Report →
                </a>
            </div>

            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.customers.store') }}" class="p-6 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="cust-sponsor" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Id</label>
                        <input
                            id="cust-sponsor"
                            type="text"
                            name="sponsor_code"
                            list="cust-sponsor-datalist"
                            value="{{ old('sponsor_code') }}"
                            placeholder="Optional (e.g. RE-1001 or SPON-ROOT)"
                            class="form-control"
                        >
                        <datalist id="cust-sponsor-datalist">
                            @foreach ($sponsors as $sp)
                                <option value="{{ $sp->associate_code }}">{{ $sp->associate_code }} — {{ $sp->user?->name }}</option>
                                @if ($sp->referral_code)
                                    <option value="{{ $sp->referral_code }}">{{ $sp->referral_code }} — {{ $sp->user?->name }}</option>
                                @endif
                            @endforeach
                        </datalist>
                        @error('sponsor_code')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="cust-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Name</label>
                        <input id="cust-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600" placeholder="Auto-filled from Sponsor Id">
                    </div>

                    <div>
                        <label for="cust-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Name <span class="text-rose-600">*</span></label>
                        <input id="cust-name" type="text" name="name" value="{{ old('name') }}" required class="form-control">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="cust-mobile" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile <span class="text-rose-600">*</span></label>
                        <input id="cust-mobile" type="text" name="mobile" value="{{ old('mobile') }}" inputmode="numeric" required class="form-control">
                        @error('mobile')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="cust-father" class="block text-xs font-semibold text-slate-700 mb-1.5">Father / Husband Name</label>
                        <input id="cust-father" type="text" name="father_husband_name" value="{{ old('father_husband_name') }}" class="form-control">
                    </div>

                    <div>
                        <label for="cust-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email <span class="text-rose-600">*</span></label>
                        <input id="cust-email" type="email" name="email" value="{{ old('email') }}" required class="form-control">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="cust-gender" class="block text-xs font-semibold text-slate-700 mb-1.5">Gender</label>
                        <select id="cust-gender" name="gender" class="form-control">
                            <option value="">Select Gender</option>
                            @foreach (['Male', 'Female', 'Other'] as $g)
                                <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="cust-dob" class="block text-xs font-semibold text-slate-700 mb-1.5">Date of Birth</label>
                        <input id="cust-dob" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control">
                    </div>

                    <div class="md:col-span-2">
                        <label for="cust-address" class="block text-xs font-semibold text-slate-700 mb-1.5">Address</label>
                        <textarea id="cust-address" name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label for="cust-country" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Country</label>
                        <select id="cust-country" name="country" class="form-control">
                            <option value="India" @selected(old('country', 'India') === 'India')>India</option>
                            <option value="Other" @selected(old('country') === 'Other')>Other</option>
                        </select>
                    </div>

                    @php
                        $indiaStatesAdminCust = config('india_locations.states', []);
                        $oldCustState = old('state');
                        $oldCustDistrict = old('district');
                    @endphp
                    <div>
                        <label for="cust-state" class="block text-xs font-semibold text-slate-700 mb-1.5">Select State</label>
                        <select id="cust-state" name="state" class="form-control" data-searchable="true">
                            <option value="">Select State</option>
                            @foreach (array_keys($indiaStatesAdminCust) as $st)
                                <option value="{{ $st }}" @selected($oldCustState === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="cust-district" class="block text-xs font-semibold text-slate-700 mb-1.5">Select District</label>
                        <select id="cust-district" name="district" class="form-control" data-searchable="true">
                            <option value="">Select District</option>
                            @if ($oldCustState && isset($indiaStatesAdminCust[$oldCustState]))
                                @foreach ($indiaStatesAdminCust[$oldCustState] as $dist)
                                    <option value="{{ $dist }}" @selected($oldCustDistrict === $dist)>{{ $dist }}</option>
                                @endforeach
                            @endif
                        </select>
                    </div>

                    <div>
                        <label for="cust-city" class="block text-xs font-semibold text-slate-700 mb-1.5">City</label>
                        <input id="cust-city" type="text" name="city" value="{{ old('city') }}" class="form-control">
                    </div>

                    <div>
                        <label for="cust-landmark" class="block text-xs font-semibold text-slate-700 mb-1.5">Landmark</label>
                        <input id="cust-landmark" type="text" name="landmark" value="{{ old('landmark') }}" class="form-control">
                    </div>

                    <div>
                        <label for="cust-pan" class="block text-xs font-semibold text-slate-700 mb-1.5">PAN No</label>
                        <input id="cust-pan" type="text" name="pan_number" maxlength="10" pattern="[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}" title="Format: ABCDE1234F" value="{{ old('pan_number') }}" placeholder="XXXXX9999X" class="form-control uppercase">
                    </div>

                    <div>
                        <label for="cust-pin" class="block text-xs font-semibold text-slate-700 mb-1.5">Pincode</label>
                        <input id="cust-pin" type="text" name="pincode" maxlength="6" pattern="[1-9][0-9]{5}" title="Enter valid 6-digit Indian PIN code" placeholder="e.g. 800001" value="{{ old('pincode') }}" inputmode="numeric" class="form-control">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Nominee Details &amp; Photo</h3>
                    <div class="grid gap-4 md:grid-cols-2">
                        <div>
                            <label for="cust-nominee" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Name</label>
                            <input id="cust-nominee" type="text" name="nominee_name" value="{{ old('nominee_name') }}" class="form-control">
                        </div>

                        <div>
                            <label for="cust-relation" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Relation</label>
                            <input id="cust-relation" type="text" name="nominee_relation" value="{{ old('nominee_relation') }}" placeholder="Spouse, Son, Father" class="form-control">
                        </div>

                        <div>
                            <label for="cust-photo" class="block text-xs font-semibold text-slate-700 mb-1.5">Upload Image</label>
                            <input id="cust-photo" type="file" name="profile_photo" accept="image/*" class="form-control text-xs">
                        </div>

                        <div>
                            <label for="cust-password" class="block text-xs font-semibold text-slate-700 mb-1.5">Login Password <span class="text-rose-600">*</span></label>
                            <input id="cust-password" type="password" name="password" required minlength="8" class="form-control">
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.customers.create') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const sponsorMap = @json($sponsorMap);
            const input = document.getElementById('cust-sponsor');
            const nameOut = document.getElementById('cust-sponsor-name');
            if (input && nameOut) {
                const sync = () => {
                    nameOut.value = sponsorMap[(input.value || '').trim().toUpperCase()] || '';
                };
                input.addEventListener('input', sync);
                input.addEventListener('change', sync);
                sync();
            }

            const indiaStates = @json(config('india_locations.states', []));
            const stateSel = document.getElementById('cust-state');
            const distSel = document.getElementById('cust-district');
            const initialDist = @json(old('district'));
            function populateCustDistricts(preserve) {
                if (!stateSel || !distSel) return;
                const list = indiaStates[stateSel.value] || [];
                const target = preserve ? (initialDist || '') : '';
                distSel.innerHTML = '<option value="">Select District</option>';
                list.forEach(function (d) {
                    const o = document.createElement('option');
                    o.value = d;
                    o.textContent = d;
                    if (d === target) o.selected = true;
                    distSel.appendChild(o);
                });
                distSel.dispatchEvent(new Event('change', { bubbles: true }));
            }
            if (stateSel && distSel) {
                stateSel.addEventListener('change', function () { populateCustDistricts(false); });
                populateCustDistricts(true);
            }
        })();
    </script>
@endsection
