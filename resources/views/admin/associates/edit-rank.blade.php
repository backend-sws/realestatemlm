@extends('layouts.admin')

@section('title', 'Edit Associate Rank — Associate Management')
@section('page-title', 'Associate Management — Edit Associate Rank')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.associates._nav')

        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Update Associate Rank / Level</h2>
                <p class="text-[11px] mt-0.5">Assign or revise an associate's rank slab with mandatory audit trail</p>
            </div>

            <form method="POST" action="{{ route('admin.associates.edit-rank.update') }}" class="p-6 space-y-5">
                @csrf
                @method('PUT')

                <div class="grid gap-4 md:grid-cols-2">
                    <div>
                        <label for="rank-assoc" class="block text-xs font-semibold text-slate-700 mb-1.5">Select Associate <span class="text-rose-600">*</span></label>
                        <select id="rank-assoc" name="associate_id" required class="form-control">
                            <option value="">Select Associate</option>
                            @foreach ($associates as $assoc)
                                <option value="{{ $assoc->id }}" @selected((int) old('associate_id', $selectedId) === $assoc->id)>
                                    {{ $assoc->associate_code }} — {{ $assoc->user?->name }} ({{ $assoc->rankSlab?->name ?? 'Standard' }})
                                </option>
                            @endforeach
                        </select>
                        @error('associate_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="rank-slab" class="block text-xs font-semibold text-slate-700 mb-1.5">Select New Rank / Level <span class="text-rose-600">*</span></label>
                        <select id="rank-slab" name="rank_slab_id" required class="form-control">
                            <option value="">Select Rank Slab</option>
                            @foreach ($rankSlabs as $slab)
                                <option value="{{ $slab->id }}" @selected((int) old('rank_slab_id') === $slab->id)>
                                    Level {{ $slab->rank_level }}: {{ $slab->name }} ({{ number_format((float) $slab->commission_rate, 1) }}%)
                                </option>
                            @endforeach
                        </select>
                        @error('rank_slab_id')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="md:col-span-2">
                        <label for="rank-reason" class="block text-xs font-semibold text-slate-700 mb-1.5">Audit Reason <span class="text-rose-600">*</span></label>
                        <input id="rank-reason" type="text" name="reason" value="{{ old('reason') }}" required placeholder="e.g. Promoted on achieving sales milestone" class="form-control">
                        @error('reason')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Update Rank</button>
                    <a href="{{ route('admin.associates.index') }}" class="btn-danger">Cancel</a>
                </div>
            </form>
        </section>
    </div>
@endsection
