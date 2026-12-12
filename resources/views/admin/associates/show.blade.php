@extends('layouts.admin')

@section('title', $associate->associate_code . ' — Complete Associate Profile')
@section('page-title', 'Associate Profile: ' . $associate->associate_code)
@section('page-subtitle', 'Complete Profile, Bank & KYC Verification (Approve / Reject with Reason) & Tree Line')

@section('content')
    <div class="space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('admin.associates.index') }}" class="btn-secondary btn-sm">← Back to Associates</a>
            <a href="{{ route('admin.genealogy.index') }}" class="btn-saffron btn-sm">Full Genealogy Tree →</a>
        </div>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Complete Personal, Address, Nominee & Bank Profile --}}
            <section class="lg:col-span-5 rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-6 py-4 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="font-display text-base font-bold">{{ $associate->user?->name }}</h2>
                        <p class="text-xs font-mono">{{ $associate->associate_code }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $associate->kyc_status === \App\Enums\KycStatus::Verified ? 'bg-emerald-100 text-emerald-900' : ($associate->kyc_status === \App\Enums\KycStatus::Rejected ? 'bg-rose-100 text-rose-900' : 'bg-amber-100 text-amber-900') }}">
                        {{ $associate->kyc_status->label() }}
                    </span>
                </div>

                <div class="p-6 space-y-5">
                    @if ($associate->kyc_status === \App\Enums\KycStatus::Rejected && $associate->kyc_rejection_reason)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-900">
                            <strong>Last Rejection Reason:</strong> {{ $associate->kyc_rejection_reason }}
                        </div>
                    @endif

                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Rank / Level</dt><dd class="font-semibold text-[#034F2F]">{{ $associate->isLeadershipAccount() ? $associate->leadershipLabel() : ($associate->rankSlab?->name ?? 'Standard Associate') }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Email</dt><dd class="font-medium">{{ str_ends_with((string) $associate->user?->email, '@associate.local') ? '—' : ($associate->user?->email ?: '—') }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Mobile</dt><dd class="font-medium">{{ $associate->user?->mobile }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Father / Husband</dt><dd class="font-medium">{{ $associate->father_husband_name ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Gender / DOB</dt><dd class="font-medium">{{ $associate->gender ?: '—' }} {{ $associate->date_of_birth ? '• ' . $associate->date_of_birth->format('d M Y') : '' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Religion / Caste</dt><dd class="font-medium">{{ $associate->religion ?: '—' }} {{ $associate->caste ? '• ' . $associate->caste : '' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Address</dt><dd class="font-medium text-right">{{ $associate->address ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">City / State / Pin</dt><dd class="font-medium text-right">{{ trim(($associate->city ?? '') . ($associate->state ? ', ' . $associate->state : '') . ($associate->pincode ? ' - ' . $associate->pincode : ''), ', -') ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Nominee</dt><dd class="font-medium">{{ $associate->nominee_name ? $associate->nominee_name . ($associate->nominee_relation ? ' (' . $associate->nominee_relation . ')' : '') : '—' }}</dd></div>
                        <div class="flex justify-between gap-2 pt-2 border-t border-slate-100"><dt class="text-slate-500">Primary Sponsor</dt><dd class="font-semibold text-[#001935]">{{ $associate->sponsor ? $associate->sponsor->associate_code . ' (' . $associate->sponsor->user?->name . ')' : 'Company Root' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">PAN No.</dt><dd class="font-mono font-semibold">{{ $pan_plain ?? $pan_masked }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Aadhar No.</dt><dd class="font-mono font-semibold">{{ $associate->aadhar_number ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Account Name</dt><dd class="font-medium">{{ $associate->account_holder_name ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Bank Account No.</dt><dd class="font-mono font-semibold">{{ $bank_plain ?? $bank_masked }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">IFSC / Bank / Branch</dt><dd class="font-medium text-right">{{ $associate->ifsc_code ?? '—' }} {{ $associate->bank_name ? '(' . $associate->bank_name . ($associate->branch_name ? ', ' . $associate->branch_name : '') . ')' : '' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Account Type</dt><dd class="font-medium">{{ $associate->account_type ?: '—' }}</dd></div>
                    </dl>

                    @if ($can_edit_kyc && ($associate->pan_document_path || $associate->bank_proof_path || $associate->aadhar_document_path))
                        <div class="pt-3 border-t border-slate-100 space-y-2">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-500">Uploaded KYC Documents</div>
                            <div class="flex flex-wrap gap-2">
                                @if ($associate->pan_document_path)
                                    <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'pan']) }}" class="btn-secondary btn-sm">
                                        View PAN Document
                                    </a>
                                @endif
                                @if ($associate->aadhar_document_path)
                                    <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'aadhar']) }}" class="btn-secondary btn-sm">
                                        View Aadhaar Document
                                    </a>
                                @endif
                                @if ($associate->bank_proof_path)
                                    <a href="{{ route('documents.kyc', ['associate' => $associate, 'type' => 'bank']) }}" class="btn-secondary btn-sm">
                                        View Bank / Cheque Proof
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </section>

            {{-- KYC Approve / Reject with Reason & Admin Document Upload --}}
            @if ($can_edit_kyc)
                <section class="lg:col-span-7 rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-6 py-4">
                        <h2 class="font-display text-base font-bold">KYC &amp; Bank Verification (Approve / Reject with Reason)</h2>
                        <p class="text-xs">Review uploaded documents, upload/update proofs if needed, and approve or reject with audit reason.</p>
                    </div>

                    <form method="POST" action="{{ route('admin.associates.kyc.update', $associate) }}" enctype="multipart/form-data" class="p-6 grid gap-4 sm:grid-cols-2">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">KYC Decision *</label>
                            <select name="kyc_status" class="form-control" required>
                                @foreach ($kycStatuses as $kyc)
                                    <option value="{{ $kyc->value }}" @selected($associate->kyc_status === $kyc)>{{ $kyc->label() }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Account Status *</label>
                            <select name="status" class="form-control" required>
                                <option value="ACTIVE" @selected($associate->status === 'ACTIVE')>ACTIVE</option>
                                <option value="INACTIVE" @selected($associate->status === 'INACTIVE')>INACTIVE</option>
                                <option value="SUSPENDED" @selected($associate->status === 'SUSPENDED')>SUSPENDED</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">PAN Number <span class="text-rose-600">*</span></label>
                            <input name="pan_number" type="text" required value="{{ old('pan_number', $associate->pan_encrypted) }}" placeholder="e.g. XXXXX9999X" class="form-control uppercase">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Aadhar No <span class="text-rose-600">*</span></label>
                            <input name="aadhar_number" type="text" required value="{{ old('aadhar_number', $associate->aadhar_number) }}" inputmode="numeric" minlength="12" maxlength="20" placeholder="12-digit Aadhaar number" class="form-control">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Account Holder Name</label>
                            <input name="account_holder_name" type="text" value="{{ old('account_holder_name', $associate->account_holder_name) }}" class="form-control">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Account Number</label>
                            <input name="bank_account_number" type="text" inputmode="numeric" value="{{ old('bank_account_number', $associate->bank_account_encrypted) }}" placeholder="Account number" class="form-control">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">IFSC Code</label>
                            <input name="ifsc_code" type="text" value="{{ old('ifsc_code', $associate->ifsc_code) }}" placeholder="SBIN0001234" class="form-control uppercase">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Bank Name</label>
                            <input name="bank_name" type="text" value="{{ old('bank_name', $associate->bank_name) }}" class="form-control">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Branch Name</label>
                            <input name="branch_name" type="text" value="{{ old('branch_name', $associate->branch_name) }}" class="form-control">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Account Type</label>
                            <select name="account_type" class="form-control">
                                <option value="">Select</option>
                                <option value="Savings" @selected(old('account_type', $associate->account_type) === 'Savings')>Savings</option>
                                <option value="Current" @selected(old('account_type', $associate->account_type) === 'Current')>Current</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Upload PAN Document <span class="text-rose-600">*</span>
                            </label>
                            <input name="pan_document" type="file" accept=".pdf,.jpg,.jpeg,.png" @if (! $associate->pan_document_path) required @endif class="form-control text-xs">
                            @if ($associate->pan_document_path)
                                <p class="mt-1 text-[11px] font-medium text-emerald-700">Uploaded (upload new file to replace)</p>
                            @endif
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">
                                Upload Aadhaar Document <span class="text-rose-600">*</span>
                            </label>
                            <input name="aadhar_document" type="file" accept=".pdf,.jpg,.jpeg,.png" @if (! $associate->aadhar_document_path) required @endif class="form-control text-xs">
                            @if ($associate->aadhar_document_path)
                                <p class="mt-1 text-[11px] font-medium text-emerald-700">Uploaded (upload new file to replace)</p>
                            @endif
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Upload Bank / Cheque Proof (Optional)</label>
                            <input name="bank_proof" type="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control text-xs">
                        </div>

                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Approval / Rejection Reason (Audit Log) *</label>
                            <input name="reason" type="text" required placeholder="e.g. Verified PAN & cancelled cheque OR Rejected: blurred PAN" class="form-control">
                        </div>

                        <div class="sm:col-span-2 pt-2">
                            <button type="submit" class="btn-primary">
                                Save KYC Decision &amp; Audit
                            </button>
                        </div>
                    </form>
                </section>
            @endif
        </div>

        {{-- Upline Chain & Visual Downline Tree Line --}}
        <section class="rounded-2xl border border-emerald-200 bg-white p-6 shadow-sm space-y-5">
            <div>
                <h2 class="font-display text-base font-bold text-[#001935]">Upline Sponsor Chain &amp; Downline Tree Line</h2>
                <p class="text-xs text-slate-600 mt-0.5">Complete hierarchy path from Company Root down through {{ $associate->associate_code }} and their downline network.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2 rounded-xl border border-emerald-100 bg-[#f6fbf8] p-3">
                <span class="rounded-lg bg-[#034F2F] px-2.5 py-1 text-xs font-bold text-white">Company Root</span>
                @foreach (array_reverse($uplineChain) as $upline)
                    <span class="text-slate-400 font-bold">→</span>
                    <a href="{{ route('admin.associates.show', $upline) }}" class="rounded-lg border border-emerald-200 bg-white px-2.5 py-1 text-xs font-semibold text-[#034F2F] hover:bg-[#eaf7f0]">
                        {{ $upline->associate_code }} ({{ $upline->user?->name }})
                    </a>
                @endforeach
                <span class="text-slate-400 font-bold">→</span>
                <span class="rounded-lg bg-[#EC7308] px-2.5 py-1 text-xs font-bold text-white">
                    {{ $associate->associate_code }} ({{ $associate->user?->name }})
                </span>
            </div>

            <x-ui.genealogy-canvas
                :id="'admin-associate-tree-' . $associate->id"
                :roots="[$downlineTree]"
                :title="'Downline Tree Line — ' . $associate->associate_code"
                subtitle="Drag to pan, zoom, or search any downline associate in this branch."
            />
        </section>

        {{-- Sponsor Change History --}}
        <section>
            <x-ui.table id="sponsor-history-table" caption="Sponsor / Upline Audit History">
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Previous Sponsor</th>
                        <th scope="col">New Sponsor</th>
                        <th scope="col">Reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($associate->sponsorHistories as $history)
                        <tr>
                            <th scope="row">{{ $history->created_at?->format('d M Y H:i') }}</th>
                            <td data-label="Previous Sponsor">{{ $history->previousSponsor?->associate_code ?? 'None' }}</td>
                            <td data-label="New Sponsor">{{ $history->newSponsor?->associate_code ?? 'Company Root' }}</td>
                            <td data-label="Reason">{{ $history->reason }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-slate-500 py-5">No sponsor history recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </section>
    </div>
@endsection
