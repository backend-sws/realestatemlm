@extends('layouts.admin')

@section('title', 'Add Lead — ' . config('app.name'))
@section('page-title', 'Add Lead')

@section('content')
    <div class="w-full">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Add Lead</h2>
                <a href="{{ route('admin.leads.report') }}" class="text-xs font-semibold text-[#034F2F] hover:underline">Lead Report →</a>
            </div>

            <form method="POST" action="{{ route('admin.leads.create.store') }}" class="p-6 space-y-5">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Source</label>
                        <select name="lead_source_id" class="form-control">
                            <option value="">Select Source</option>
                            @foreach ($sources as $src)
                                <option value="{{ $src->id }}" @selected(old('lead_source_id') == $src->id)>{{ $src->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Category</label>
                        <select name="lead_category_id" class="form-control">
                            <option value="">Select Category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('lead_category_id') == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Name *</label>
                        <input name="name" type="text" required value="{{ old('name') }}" placeholder="Full Name" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Estimated Price (₹)</label>
                        <input name="estimated_price" type="number" step="0.01" min="0" value="{{ old('estimated_price') }}" placeholder="e.g. 1800000" class="form-control">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile No *</label>
                        <input name="mobile" type="text" required value="{{ old('mobile') }}" placeholder="10-digit mobile" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Alternate No</label>
                        <input name="alternate_mobile" type="text" value="{{ old('alternate_mobile') }}" placeholder="Alternate phone" class="form-control">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input name="email" type="email" value="{{ old('email') }}" placeholder="email@example.com" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Assign Associate / Project</label>
                        <div class="grid grid-cols-2 gap-2">
                            <select name="owner_associate_id" class="form-control">
                                <option value="">Direct (No Associate)</option>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}" @selected(old('owner_associate_id') == $assoc->id)>{{ $assoc->associate_code }} - {{ $assoc->user?->name }}</option>
                                @endforeach
                            </select>
                            <select name="interested_project_id" class="form-control">
                                <option value="">Select Project</option>
                                @foreach ($projects as $proj)
                                    <option value="{{ $proj->id }}" @selected(old('interested_project_id') == $proj->id)>{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Address</label>
                        <textarea name="address" rows="2" class="form-control" placeholder="Street, locality...">{{ old('address') }}</textarea>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Country</label>
                        <input name="country" type="text" value="{{ old('country', 'India') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">State</label>
                        <input name="state" type="text" value="{{ old('state') }}" placeholder="e.g. Bihar, UP, Delhi" class="form-control">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                        <input name="city" type="text" value="{{ old('city') }}" placeholder="City" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Pincode</label>
                        <input name="pincode" type="text" value="{{ old('pincode') }}" placeholder="Pincode" class="form-control">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lead Date</label>
                        <input name="lead_date" type="date" value="{{ old('lead_date', now()->toDateString()) }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Follow Up Date</label>
                        <input name="follow_up_date" type="date" value="{{ old('follow_up_date') }}" class="form-control">
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Next Follow Up Date</label>
                        <input name="next_follow_up_date" type="date" value="{{ old('next_follow_up_date') }}" class="form-control">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Select Status</label>
                            <select name="status" class="form-control">
                                @foreach (['NEW', 'CONTACTED', 'QUALIFIED', 'CONVERTED', 'CLOSED'] as $st)
                                    <option value="{{ $st }}" @selected(old('status', 'NEW') === $st)>{{ $st }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Priority</label>
                            <select name="priority" class="form-control">
                                @foreach (['Low', 'Medium', 'High'] as $pr)
                                    <option value="{{ $pr }}" @selected(old('priority', 'Medium') === $pr)>{{ $pr }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Remark</label>
                        <textarea name="remark" rows="2" class="form-control" placeholder="Client notes or follow-up details...">{{ old('remark') }}</textarea>
                    </div>
                </div>

                <div class="flex items-center gap-2 pt-3 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Submit</button>
                    <a href="{{ route('admin.leads.report') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection
