@extends('layouts.admin')

@section('title', 'Add Associate — Associate Management')
@section('page-title', 'Associate Management — Add Associate')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        @php
            $sponsorMap = $sponsors->mapWithKeys(fn ($sp) => [
                strtoupper($sp->associate_code) => $sp->user?->name ?? $sp->associate_code,
                strtoupper((string) $sp->referral_code) => $sp->user?->name ?? $sp->associate_code,
            ]);
        @endphp

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">Add Associate</h2>
                    <p class="text-[11px] mt-0.5">Onboard a new associate under a sponsor with complete personal, KYC &amp; nominee details</p>
                </div>
                <a href="{{ route('admin.associates.index') }}" class="rounded-lg px-3 py-1.5 text-xs font-semibold transition">
                    Associate Report →
                </a>
            </div>

            <form method="POST" action="{{ route('admin.associates.store') }}" class="p-6 space-y-5">
                @csrf

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="add-assoc-sponsor" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Id <span class="text-rose-600">*</span></label>
                        <select id="add-assoc-sponsor" name="sponsor_code" required class="form-control" data-searchable="true">
                            <option value="">Select Sponsor</option>
                            @foreach ($sponsors as $sp)
                                @php
                                    $oldSp = strtoupper((string) old('sponsor_code'));
                                    $isSelSp = $oldSp !== '' && ($oldSp === strtoupper($sp->associate_code) || ($sp->referral_code && $oldSp === strtoupper($sp->referral_code)));
                                @endphp
                                <option value="{{ $sp->associate_code }}" @selected($isSelSp)>{{ $sp->associate_code }} — {{ $sp->user?->name }}</option>
                            @endforeach
                        </select>
                        @error('sponsor_code')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-assoc-sponsor-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Sponsor Name</label>
                        <input id="add-assoc-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600" placeholder="Auto-filled from Sponsor Id">
                    </div>

                    <div>
                        <label for="add-assoc-level" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Level</label>
                        <select id="add-assoc-level" name="rank_slab_id" class="form-control">
                            <option value="">Select Level</option>
                            @foreach ($rankSlabs as $slab)
                                <option value="{{ $slab->id }}" @selected((int) old('rank_slab_id') === $slab->id)>
                                    {{ $slab->name }} ({{ number_format((float) $slab->commission_rate, 1) }}%)
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add-assoc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">Name <span class="text-rose-600">*</span></label>
                        <input id="add-assoc-name" type="text" name="name" value="{{ old('name') }}" required class="form-control">
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-assoc-mobile" class="block text-xs font-semibold text-slate-700 mb-1.5">Mobile <span class="text-rose-600">*</span></label>
                        <input id="add-assoc-mobile" type="text" name="mobile" value="{{ old('mobile') }}" inputmode="numeric" required class="form-control">
                        @error('mobile')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-assoc-father" class="block text-xs font-semibold text-slate-700 mb-1.5">Father / Husband Name</label>
                        <input id="add-assoc-father" type="text" name="father_husband_name" value="{{ old('father_husband_name') }}" class="form-control">
                    </div>

                    <div>
                        <label for="add-assoc-email" class="block text-xs font-semibold text-slate-700 mb-1.5">Email <span class="text-slate-400 font-normal">(Optional)</span></label>
                        <input id="add-assoc-email" type="email" name="email" value="{{ old('email') }}" placeholder="Optional — associate can login via Associate ID" class="form-control">
                        @error('email')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-assoc-gender" class="block text-xs font-semibold text-slate-700 mb-1.5">Gender</label>
                        <select id="add-assoc-gender" name="gender" class="form-control">
                            <option value="">Select Gender</option>
                            @foreach (['Male', 'Female', 'Other'] as $g)
                                <option value="{{ $g }}" @selected(old('gender') === $g)>{{ $g }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add-assoc-religion" class="block text-xs font-semibold text-slate-700 mb-1.5">Religion</label>
                        <select id="add-assoc-religion" name="religion" class="form-control">
                            <option value="">Select Religion</option>
                            @foreach (['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Other'] as $rel)
                                <option value="{{ $rel }}" @selected(old('religion') === $rel)>{{ $rel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add-assoc-caste" class="block text-xs font-semibold text-slate-700 mb-1.5">Caste</label>
                        <select id="add-assoc-caste" name="caste" class="form-control">
                            <option value="">Select Caste</option>
                            @foreach (['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'] as $cst)
                                <option value="{{ $cst }}" @selected(old('caste') === $cst)>{{ $cst }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-2">
                        <label for="add-assoc-address" class="block text-xs font-semibold text-slate-700 mb-1.5">Address</label>
                        <textarea id="add-assoc-address" name="address" rows="2" class="form-control">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label for="add-assoc-country" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Country</label>
                        <select id="add-assoc-country" name="country" class="form-control">
                            <option value="India" @selected(old('country', 'India') === 'India')>India</option>
                            <option value="Other" @selected(old('country') === 'Other')>Other</option>
                        </select>
                    </div>

                    @php
                        $indiaStates = config('india_locations.states', []);
                        $selectedState = old('state', 'Bihar');
                        $selectedDistrict = old('district', '');
                        $autoPassword = old('password', 'RE@' . random_int(100000, 999999));
                    @endphp
                    <div>
                        <label for="add-assoc-state" class="block text-xs font-semibold text-slate-700 mb-1.5">Select State</label>
                        <select id="add-assoc-state" name="state" class="form-control" data-searchable="true">
                            <option value="">Select State</option>
                            @foreach (array_keys($indiaStates) as $stateName)
                                <option value="{{ $stateName }}" @selected($selectedState === $stateName)>{{ $stateName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="add-assoc-district" class="block text-xs font-semibold text-slate-700 mb-1.5">Select District</label>
                        <select id="add-assoc-district" name="district" class="form-control" data-searchable="true">
                            <option value="">Select District</option>
                        </select>
                    </div>

                    <div>
                        <label for="add-assoc-city" class="block text-xs font-semibold text-slate-700 mb-1.5">City / Town</label>
                        <input id="add-assoc-city" type="text" name="city" value="{{ old('city') }}" class="form-control">
                    </div>

                    <div>
                        <label for="add-assoc-landmark" class="block text-xs font-semibold text-slate-700 mb-1.5">Landmark</label>
                        <input id="add-assoc-landmark" type="text" name="landmark" value="{{ old('landmark') }}" class="form-control">
                    </div>

                    <div>
                        <label for="add-assoc-pan" class="block text-xs font-semibold text-slate-700 mb-1.5">PAN No <span class="text-rose-600">*</span></label>
                        <input id="add-assoc-pan" type="text" name="pan_number" value="{{ old('pan_number') }}" required placeholder="XXXXX9999X" class="form-control uppercase">
                        @error('pan_number')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="add-assoc-aadhar" class="block text-xs font-semibold text-slate-700 mb-1.5">Aadhar No</label>
                        <input id="add-assoc-aadhar" type="text" name="aadhar_number" value="{{ old('aadhar_number') }}" inputmode="numeric" class="form-control">
                    </div>

                    <div>
                        <label for="add-assoc-pin" class="block text-xs font-semibold text-slate-700 mb-1.5">Pincode</label>
                        <input id="add-assoc-pin" type="text" name="pincode" value="{{ old('pincode') }}" inputmode="numeric" class="form-control">
                    </div>

                    <div>
                        <label for="add-assoc-dob" class="block text-xs font-semibold text-slate-700 mb-1.5">Date of Birth</label>
                        <input id="add-assoc-dob" type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" class="form-control">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <h3 class="font-display text-sm font-bold text-[#001935]">Nominee Details</h3>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="add-assoc-nominee" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Name</label>
                            <input id="add-assoc-nominee" type="text" name="nominee_name" value="{{ old('nominee_name') }}" class="form-control">
                        </div>

                        <div>
                            <label for="add-assoc-relation" class="block text-xs font-semibold text-slate-700 mb-1.5">Nominee Relation</label>
                            <input id="add-assoc-relation" type="text" name="nominee_relation" value="{{ old('nominee_relation') }}" placeholder="Spouse, Son, Father" class="form-control">
                        </div>

                        <div>
                            <label for="add-assoc-password" class="block text-xs font-semibold text-slate-700 mb-1.5">Login Password (Auto-Generated) <span class="text-rose-600">*</span></label>
                            <div class="flex items-center gap-2">
                                <input id="add-assoc-password" type="text" name="password" value="{{ $autoPassword }}" required minlength="8" class="form-control font-mono font-semibold">
                                <button type="button" id="regen-assoc-password" class="btn-outline btn-sm shrink-0">Regenerate</button>
                            </div>
                            @error('password')
                                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>
                </div>

                @if ($showLegacyBusinessFields)
                <div class="pt-4 border-t border-slate-200 space-y-3">
                    <div>
                        <h3 class="font-display text-sm font-bold text-[#001935]">Prior Company Opening Business (Rewards Only)</h3>
                        <p class="text-[11px] text-slate-500">Optional: For associates joining from a previous company. Used strictly to unlock milestone rewards (no commission or rank promotion is calculated on this amount).</p>
                    </div>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label for="add-assoc-legacy-self" class="block text-xs font-semibold text-slate-700 mb-1.5">Prior Self Business (₹)</label>
                            <input id="add-assoc-legacy-self" type="number" step="0.01" min="0" name="legacy_self_business" value="{{ old('legacy_self_business', '0') }}" class="form-control">
                        </div>

                        <div>
                            <label for="add-assoc-legacy-group" class="block text-xs font-semibold text-slate-700 mb-1.5">Prior Team / Group Business (₹)</label>
                            <input id="add-assoc-legacy-group" type="number" step="0.01" min="0" name="legacy_group_business" value="{{ old('legacy_group_business', '0') }}" class="form-control">
                        </div>

                        <div>
                            <label for="add-assoc-reward-rank" class="block text-xs font-semibold text-slate-700 mb-1.5">Rewards Unlock Starting Rank</label>
                            <select id="add-assoc-reward-rank" name="reward_starting_rank_level" class="form-control">
                                <option value="">Default (All Ranks from Rank 1)</option>
                                @foreach ($rankSlabs as $slab)
                                    <option value="{{ $slab->rank_level }}" @selected((int) old('reward_starting_rank_level') === (int) $slab->rank_level)>
                                        Rank {{ $slab->rank_level }} — {{ $slab->name }} ({{ $slab->reward_name ?: 'No Reward' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                @endif

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.associates.create') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function () {
            const sponsorMap = @json($sponsorMap);
            const input = document.getElementById('add-assoc-sponsor');
            const nameOut = document.getElementById('add-assoc-sponsor-name');
            if (input && nameOut) {
                const sync = () => {
                    nameOut.value = sponsorMap[(input.value || '').trim().toUpperCase()] || '';
                };
                input.addEventListener('input', sync);
                input.addEventListener('change', sync);
                sync();
            }

            const indiaStates = @json($indiaStates);
            const stateSelect = document.getElementById('add-assoc-state');
            const districtSelect = document.getElementById('add-assoc-district');
            const initialDistrict = @json($selectedDistrict);

            function populateDistricts(keepSelected) {
                if (!stateSelect || !districtSelect) return;
                const state = stateSelect.value;
                const districts = indiaStates[state] || [];
                districtSelect.innerHTML = '<option value="">Select District</option>';
                districts.forEach(function (d) {
                    const opt = document.createElement('option');
                    opt.value = d;
                    opt.textContent = d;
                    if (keepSelected && d === initialDistrict) {
                        opt.selected = true;
                    }
                    districtSelect.appendChild(opt);
                });
                districtSelect.dispatchEvent(new Event('change', { bubbles: true }));
            }

            if (stateSelect) {
                stateSelect.addEventListener('change', function () {
                    populateDistricts(false);
                });
                populateDistricts(true);
            }

            const regenBtn = document.getElementById('regen-assoc-password');
            const pwInput = document.getElementById('add-assoc-password');
            if (regenBtn && pwInput) {
                regenBtn.addEventListener('click', function () {
                    const num = Math.floor(100000 + Math.random() * 900000);
                    pwInput.value = 'NKS@' + num;
                });
            }
        })();
    </script>
@endsection
