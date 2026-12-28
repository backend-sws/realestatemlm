@extends('layouts.admin')

@section('title', 'Associates & KYC — ' . config('app.name'))
@section('page-title', 'Associate Network & KYC Directory')
@section('page-subtitle', 'Onboard associates under active sponsors, update account details, and manage KYC verification')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        @if ($creds = session('created_associate_credentials'))
            @php
                $shareText = "Associate Login Details\nName: {$creds['name']}\nAssociate ID: {$creds['associate_code']}\nEmail: {$creds['email']}\nPassword: {$creds['password']}\nLogin URL: " . route('login');
            @endphp
            <section class="rounded-2xl border-2 border-emerald-400 bg-emerald-50/90 p-5 shadow-sm space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-sm font-bold text-emerald-950 uppercase tracking-wide">
                            Associate Created — Share Login Credentials
                        </h2>
                        <p class="text-xs text-emerald-800">Associate can sign in using their <strong>Associate ID</strong>, <strong>Email</strong>, or <strong>Mobile</strong>.</p>
                    </div>
                    <button type="button" data-copy-text="{{ $shareText }}" class="btn-primary btn-sm">
                        Copy ID &amp; Password
                    </button>
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5 bg-white rounded-xl border border-emerald-200 p-4 text-xs">
                    <div>
                        <div class="text-slate-500">Associate ID</div>
                        <div class="font-mono font-bold text-sm text-[#034F2F]">{{ $creds['associate_code'] }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Password</div>
                        <div class="font-mono font-bold text-sm text-rose-700">{{ $creds['password'] }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Name</div>
                        <div class="font-semibold text-slate-900">{{ $creds['name'] }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Mobile</div>
                        <div class="font-mono text-slate-800">{{ $creds['mobile'] }}</div>
                    </div>
                    <div>
                        <div class="text-slate-500">Email</div>
                        <div class="font-mono text-slate-800 truncate">{{ $creds['email'] }}</div>
                    </div>
                </div>
            </section>
        @endif

        {{-- Search & Filters + Onboard CTA --}}
        <div class="flex flex-wrap items-end justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
            <search class="w-full sm:flex-1 sm:min-w-[240px]">
                <form method="GET" action="{{ route('admin.associates.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    <div>
                        <label for="a-search" class="block text-xs font-semibold text-slate-700 mb-1">Search ID, Name, Mobile or Email</label>
                        <input id="a-search" name="search" type="search" value="{{ $search }}" placeholder="e.g. RE-1001 or SPON-ROOT" class="form-control">
                    </div>
                    <div>
                        <label for="a-kyc" class="block text-xs font-semibold text-slate-700 mb-1">KYC Status</label>
                        <select id="a-kyc" name="kyc_status" class="form-control">
                            <option value="">All KYC Statuses</option>
                            @foreach ($kycStatuses as $kyc)
                                <option value="{{ $kyc->value }}" @selected($kycFilter === $kyc->value)>{{ $kyc->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="a-status" class="block text-xs font-semibold text-slate-700 mb-1">Account Status</label>
                        <select id="a-status" name="status" class="form-control">
                            <option value="">All Account States</option>
                            @foreach (['ACTIVE', 'INACTIVE', 'SUSPENDED'] as $st)
                                <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.associates.index') }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            @if (auth()->user()->canAccess('sub.associates.add.create') || auth()->user()->canAccess('module.associates.create'))
                <button type="button" command="show-modal" commandfor="create-associate-modal" class="btn-primary shrink-0">
                    + Onboard Associate
                </button>
            @endif
        </div>

        {{-- Directory Table --}}
        <section class="space-y-4">
            <x-ui.table id="associates-directory-table" :caption="'Associates Directory (' . $associates->total() . ' total)'">
                <thead>
                    <tr>
                        <th scope="col">Associate ID</th>
                        <th scope="col">Name & Contact</th>
                        <th scope="col">Rank &amp; %</th>
                        <th scope="col">Sponsor</th>
                        <th scope="col">KYC</th>
                        <th scope="col">Status</th>
                        <th scope="col">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($associates as $associate)
                        <tr>
                            <th scope="row">{{ $associate->associate_code }}</th>
                            <td data-label="Name">
                                <div class="font-semibold text-slate-900">{{ $associate->user?->name }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $associate->user?->mobile }}</div>
                            </td>
                            <td data-label="Rank">
                                @if ($associate->isLeadershipAccount())
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border-amber-200 text-amber-900 border px-2.5 py-0.5 text-xs font-bold">
                                        {{ $associate->leadershipLabel() }}
                                    </span>
                                @else
                                    @php
                                        $displaySlab = $associate->rankSlab ?? $rankSlabs->first();
                                    @endphp
                                    @if ($displaySlab)
                                        <span class="inline-flex items-center gap-1 rounded-full {{ $associate->rankSlab ? 'bg-indigo-50 border-indigo-200 text-indigo-900' : 'bg-slate-100 border-slate-200 text-slate-700' }} border px-2.5 py-0.5 text-xs font-bold">
                                            {{ $displaySlab->name }} ({{ number_format((float) $displaySlab->commission_rate, 2) }}%)
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">—</span>
                                    @endif
                                @endif
                            </td>
                            <td data-label="Sponsor">{{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</td>
                            <td data-label="KYC">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">
                                    {{ $associate->kyc_status->label() }}
                                </span>
                            </td>
                            <td data-label="Status">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $associate->status === 'ACTIVE' ? 'bg-emerald-50 text-emerald-800' : 'bg-rose-50 text-rose-800' }}">
                                    {{ $associate->status }}
                                </span>
                            </td>
                            <td data-label="Actions">
                                <div class="flex flex-wrap items-center gap-2">
                                    @if (auth()->user()->canAccess('sub.associates.report.edit') || auth()->user()->canAccess('module.associates.edit'))
                                        <button type="button" command="show-modal" commandfor="edit-associate-{{ $associate->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                        <button type="button" command="show-modal" commandfor="password-associate-{{ $associate->id }}" class="btn-secondary btn-sm">
                                            Password
                                        </button>
                                    @endif
                                    @if ((auth()->user()->canAccess('sub.associates.report.delete') || auth()->user()->canAccess('module.associates.delete')) && ! $associate->isLeadershipAccount())
                                        <form method="POST" action="{{ route('admin.associates.destroy', $associate) }}" onsubmit="return confirm('Soft-delete associate {{ $associate->associate_code }}?');" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-danger btn-sm">Delete</button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.associates.show', $associate) }}" class="btn-primary btn-sm">
                                        View / KYC →
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-slate-500 py-8">No matching associates found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            @if ($associates->hasPages())
                <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                    {{ $associates->links() }}
                </div>
            @endif
        </section>

        @if (auth()->user()->canAccess('sub.associates.add.create') || auth()->user()->canAccess('module.associates.create') || auth()->user()->canAccess('sub.associates.report.edit') || auth()->user()->canAccess('module.associates.edit'))
            @php
                $sponsorMap = $sponsors->mapWithKeys(fn ($sp) => [
                    strtoupper($sp->associate_code) => $sp->user?->name ?? $sp->associate_code,
                    strtoupper((string) $sp->referral_code) => $sp->user?->name ?? $sp->associate_code,
                ]);
            @endphp
            <x-ui.modal id="create-associate-modal" title="Add Associate (Complete Onboarding)">
                <form method="POST" action="{{ route('admin.associates.store') }}" class="space-y-4" data-validate>
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sponsor Id *</label>
                            <select id="admin-assoc-sponsor" name="sponsor_code" required class="form-control" data-searchable="true">
                                <option value="">Select Sponsor (SPON-ROOT or RE-1001)</option>
                                @foreach ($sponsors as $sp)
                                    <option value="{{ $sp->associate_code }}">{{ $sp->associate_code }} — {{ $sp->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sponsor Name</label>
                            <input id="admin-assoc-sponsor-name" type="text" readonly class="form-control bg-slate-100 text-slate-600" placeholder="Auto-filled">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Level</label>
                            <select name="rank_slab_id" class="form-control">
                                <option value="">Select Level (Default)</option>
                                @foreach ($rankSlabs as $slab)
                                    <option value="{{ $slab->id }}">{{ $slab->name }} ({{ number_format((float) $slab->commission_rate, 1) }}%)</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Name *</label>
                            <input name="name" type="text" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                            <input name="mobile" type="text" inputmode="numeric" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Father / Husband Name</label>
                            <input name="father_husband_name" type="text" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email <span class="text-slate-400 font-normal">(Optional)</span></label>
                            <input name="email" type="email" placeholder="Optional" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                            <select name="gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                            <textarea name="address" rows="2" class="form-control"></textarea>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Country</label>
                            <select name="country" class="form-control">
                                <option value="India">India</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        @php
                            $indiaStatesModal = config('india_locations.states', []);
                            $autoModalPassword = 'RE@' . random_int(100000, 999999);
                        @endphp
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select State</label>
                            <select id="modal-assoc-state" name="state" class="form-control" data-searchable="true">
                                <option value="">Select State</option>
                                @foreach (array_keys($indiaStatesModal) as $stateName)
                                    <option value="{{ $stateName }}" @selected($stateName === 'Bihar')>{{ $stateName }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select District</label>
                            <select id="modal-assoc-district" name="district" class="form-control" data-searchable="true">
                                <option value="">Select District</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                            <input name="city" type="text" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Landmark</label>
                            <input name="landmark" type="text" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">PAN No *</label>
                            <input name="pan_number" type="text" required placeholder="ABCDE1234F" class="form-control uppercase">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Aadhar No</label>
                            <input name="aadhar_number" type="text" inputmode="numeric" placeholder="12-digit Aadhar" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Pincode</label>
                            <input name="pincode" type="text" inputmode="numeric" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                            <input name="date_of_birth" type="date" class="form-control">
                        </div>
                        <div class="sm:col-span-2 pt-2 border-t border-slate-100">
                            <div class="text-xs font-bold text-[#034F2F] uppercase tracking-wider mb-2">Nominee Details</div>
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Name</label>
                                    <input name="nominee_name" type="text" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Relation</label>
                                    <input name="nominee_relation" type="text" placeholder="Spouse, Son, Father" class="form-control">
                                </div>
                            </div>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Login Password (Auto-Generated) *</label>
                            <input name="password" type="text" value="{{ $autoModalPassword }}" required minlength="8" class="form-control font-mono font-semibold">
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="submit" class="btn-primary">Submit</button>
                    </div>
                </form>
            </x-ui.modal>
            <script>
                (function () {
                    const sponsorMap = @json($sponsorMap);
                    const input = document.getElementById('admin-assoc-sponsor');
                    const nameOut = document.getElementById('admin-assoc-sponsor-name');
                    if (input && nameOut) {
                        const sync = () => {
                            nameOut.value = sponsorMap[(input.value || '').trim().toUpperCase()] || '';
                        };
                        input.addEventListener('input', sync);
                        input.addEventListener('change', sync);
                    }

                    const indiaStatesModal = @json($indiaStatesModal);
                    const mState = document.getElementById('modal-assoc-state');
                    const mDistrict = document.getElementById('modal-assoc-district');
                    function populateModalDistricts() {
                        if (!mState || !mDistrict) return;
                        const list = indiaStatesModal[mState.value] || [];
                        mDistrict.innerHTML = '<option value="">Select District</option>';
                        list.forEach(function (d) {
                            const o = document.createElement('option');
                            o.value = d;
                            o.textContent = d;
                            mDistrict.appendChild(o);
                        });
                        mDistrict.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                    if (mState) {
                        mState.addEventListener('change', populateModalDistricts);
                        populateModalDistricts();
                    }
                })();
            </script>

            @foreach ($associates as $associate)
                <x-ui.modal id="edit-associate-{{ $associate->id }}" :title="'Edit Associate — ' . $associate->associate_code">
                    <form method="POST" action="{{ route('admin.associates.update', $associate) }}" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Full Name *</label>
                                <input type="text" name="name" value="{{ $associate->user?->name }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                                <input type="text" name="mobile" value="{{ $associate->user?->mobile }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email <span class="text-slate-400 font-normal">(Optional)</span></label>
                                <input type="email" name="email" value="{{ str_ends_with((string) $associate->user?->email, '@associate.local') ? '' : $associate->user?->email }}" placeholder="Optional" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Account Status *</label>
                                <select name="status" class="form-control" required>
                                    @foreach (['ACTIVE', 'INACTIVE', 'SUSPENDED'] as $st)
                                        <option value="{{ $st }}" @selected($associate->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @unless ($associate->isLeadershipAccount())
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Sponsor</label>
                                    <select name="sponsor_id" class="form-control">
                                        @foreach ($sponsors as $sp)
                                            @if ($sp->id !== $associate->id)
                                                <option value="{{ $sp->id }}" @selected((int) $associate->sponsor_id === $sp->id)>
                                                    {{ $sp->associate_code }} — {{ $sp->user?->name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Select Level</label>
                                    <select name="rank_slab_id" class="form-control">
                                        <option value="">Select Level (Default)</option>
                                        @foreach ($rankSlabs as $slab)
                                            <option value="{{ $slab->id }}" @selected((int) $associate->rank_slab_id === $slab->id)>
                                                {{ $slab->name }} ({{ number_format((float) $slab->commission_rate, 1) }}%)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endunless
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Father / Husband Name</label>
                                <input type="text" name="father_husband_name" value="{{ $associate->father_husband_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Gender</label>
                                <select name="gender" class="form-control">
                                    <option value="">Select Gender</option>
                                    @foreach (['Male', 'Female', 'Other'] as $g)
                                        <option value="{{ $g }}" @selected($associate->gender === $g)>{{ $g }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Date of Birth</label>
                                <input type="date" name="date_of_birth" value="{{ $associate->date_of_birth?->format('Y-m-d') }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Religion</label>
                                <select name="religion" class="form-control">
                                    <option value="">Select Religion</option>
                                    @foreach (['Hindu', 'Muslim', 'Christian', 'Sikh', 'Buddhist', 'Jain', 'Other'] as $rel)
                                        <option value="{{ $rel }}" @selected($associate->religion === $rel)>{{ $rel }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Caste</label>
                                <select name="caste" class="form-control">
                                    <option value="">Select Caste</option>
                                    @foreach (['General', 'OBC', 'SC', 'ST', 'EWS', 'Other'] as $cst)
                                        <option value="{{ $cst }}" @selected($associate->caste === $cst)>{{ $cst }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                                <textarea name="address" rows="2" class="form-control">{{ $associate->address }}</textarea>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Country</label>
                                <select name="country" class="form-control">
                                    <option value="India" @selected(($associate->country ?: 'India') === 'India')>India</option>
                                    <option value="Other" @selected($associate->country === 'Other')>Other</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">State</label>
                                <select name="state" class="form-control edit-assoc-state" data-district-target="edit-assoc-district-{{ $associate->id }}">
                                    <option value="">Select State</option>
                                    @foreach (array_keys($indiaStatesModal) as $stName)
                                        <option value="{{ $stName }}" @selected($associate->state === $stName)>{{ $stName }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">District</label>
                                <select id="edit-assoc-district-{{ $associate->id }}" name="district" data-current="{{ $associate->district }}" class="form-control">
                                    <option value="">Select District</option>
                                    @if ($associate->district)
                                        <option value="{{ $associate->district }}" selected>{{ $associate->district }}</option>
                                    @endif
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">City / Town</label>
                                <input type="text" name="city" value="{{ $associate->city }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Landmark</label>
                                <input type="text" name="landmark" value="{{ $associate->landmark }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Pincode</label>
                                <input type="text" name="pincode" value="{{ $associate->pincode }}" inputmode="numeric" maxlength="6" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">PAN No</label>
                                <input type="text" name="pan_number" value="{{ $associate->pan_encrypted }}" placeholder="XXXXX9999X" class="form-control uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Aadhar No</label>
                                <input type="text" name="aadhar_number" value="{{ $associate->aadhar_number }}" inputmode="numeric" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Name</label>
                                <input type="text" name="nominee_name" value="{{ $associate->nominee_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Nominee Relation</label>
                                <input type="text" name="nominee_relation" value="{{ $associate->nominee_relation }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Account Holder Name</label>
                                <input type="text" name="account_holder_name" value="{{ $associate->account_holder_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Account No</label>
                                <input type="text" name="bank_account_number" value="{{ $associate->bank_account_encrypted }}" inputmode="numeric" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">IFSC Code</label>
                                <input type="text" name="ifsc_code" value="{{ $associate->ifsc_code }}" class="form-control uppercase">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Name</label>
                                <input type="text" name="bank_name" value="{{ $associate->bank_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Branch Name</label>
                                <input type="text" name="branch_name" value="{{ $associate->branch_name }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Account Type</label>
                                <select name="account_type" class="form-control">
                                    <option value="">Select</option>
                                    <option value="Savings" @selected($associate->account_type === 'Savings')>Savings</option>
                                    <option value="Current" @selected($associate->account_type === 'Current')>Current</option>
                                </select>
                            </div>
                            <div class="sm:col-span-2 rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5 space-y-3">
                                <div class="text-xs font-bold text-[#034F2F]">KYC &amp; Bank Cheque Document Uploads (PDF / JPG / PNG, max 5MB)</div>
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[11px] font-semibold text-slate-700">PAN Document</label>
                                            @if ($associate->pan_document_path)
                                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'pan']) }}" target="_blank" class="text-[10px] font-bold text-emerald-700 hover:underline">View Current</a>
                                            @endif
                                        </div>
                                        <input type="file" name="pan_document" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[11px] font-semibold text-slate-700">Aadhar Document</label>
                                            @if ($associate->aadhar_document_path)
                                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'aadhar']) }}" target="_blank" class="text-[10px] font-bold text-emerald-700 hover:underline">View Current</a>
                                            @endif
                                        </div>
                                        <input type="file" name="aadhar_document" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <label class="block text-[11px] font-semibold text-slate-700">Bank Cheque / Proof</label>
                                            @if ($associate->bank_proof_path)
                                                <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'bank']) }}" target="_blank" class="text-[10px] font-bold text-emerald-700 hover:underline">View Current</a>
                                            @endif
                                        </div>
                                        <input type="file" name="bank_proof" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                                    </div>
                                </div>
                            </div>
                            @if ($showLegacyBusinessFields)
                                <div class="sm:col-span-2 rounded-xl border border-amber-200 bg-amber-50/60 p-3 space-y-3">
                                    <div class="text-xs font-bold text-amber-950">Prior Company Opening Business (Rewards Only — No Commission)</div>
                                    <div class="grid gap-3 sm:grid-cols-3">
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Prior Self Business (₹)</label>
                                            <input type="number" step="0.01" min="0" name="legacy_self_business" value="{{ (float) ($associate->legacy_self_business ?? 0) }}" class="form-control">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Prior Team Business (₹)</label>
                                            <input type="number" step="0.01" min="0" name="legacy_group_business" value="{{ (float) ($associate->legacy_group_business ?? 0) }}" class="form-control">
                                        </div>
                                        <div>
                                            <label class="block text-[11px] font-semibold text-slate-700 mb-1">Rewards Start Rank</label>
                                            <select name="reward_starting_rank_level" class="form-control">
                                                <option value="">Default (Rank 1+)</option>
                                                @foreach ($rankSlabs as $slab)
                                                    <option value="{{ $slab->rank_level }}" @selected((int) $associate->reward_starting_rank_level === (int) $slab->rank_level)>
                                                        Rank {{ $slab->rank_level }} — {{ $slab->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            @endif
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason for Change *</label>
                                <input type="text" name="reason" required placeholder="e.g. Verified contact update per request" class="form-control">
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Save Changes</button>
                        </div>
                    </form>
                </x-ui.modal>

                <x-ui.modal id="password-associate-{{ $associate->id }}" :title="'Change Password — ' . $associate->associate_code">
                    <form method="POST" action="{{ route('admin.associates.password.update', $associate) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-700">
                            Changing login password for <strong class="text-[#001935]">{{ $associate->user?->name }}</strong>
                            (<span class="font-mono font-semibold">{{ $associate->associate_code }}</span>)
                        </div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block text-xs font-semibold text-slate-700">New Password *</label>
                                    <button type="button"
                                        onclick="const p='RE@'+Math.floor(100000+Math.random()*900000); const f=this.closest('form'); f.querySelector('input[name=password]').value=p; f.querySelector('input[name=password_confirmation]').value=p;"
                                        class="text-[11px] font-semibold text-emerald-700 hover:underline">
                                        Auto-Generate
                                    </button>
                                </div>
                                <input type="text" name="password" required minlength="8" maxlength="64" placeholder="Min 8 characters" class="form-control font-mono font-semibold">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password *</label>
                                <input type="text" name="password_confirmation" required minlength="8" maxlength="64" placeholder="Re-enter password" class="form-control font-mono font-semibold">
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Reason <span class="text-slate-400 font-normal">(Optional)</span></label>
                                <input type="text" name="reason" placeholder="e.g. Associate forgot password" class="form-control">
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Update Password</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
            <script>
                (function () {
                    const editStates = @json($indiaStatesModal);
                    document.querySelectorAll('.edit-assoc-state').forEach(function (stSel) {
                        const distSel = document.getElementById(stSel.dataset.districtTarget || '');
                        if (!distSel) return;
                        function fill() {
                            const current = distSel.dataset.current || '';
                            const list = editStates[stSel.value] || [];
                            distSel.innerHTML = '<option value="">Select District</option>';
                            list.forEach(function (d) {
                                const o = document.createElement('option');
                                o.value = d;
                                o.textContent = d;
                                if (d === current) o.selected = true;
                                distSel.appendChild(o);
                            });
                        }
                        stSel.addEventListener('change', function () {
                            distSel.dataset.current = '';
                            fill();
                        });
                        fill();
                    });
                })();
            </script>
        @endif
    </div>
@endsection
