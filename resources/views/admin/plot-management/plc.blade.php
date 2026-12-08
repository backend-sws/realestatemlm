@extends('layouts.admin')

@section('title', 'Add PLC — Plot Management')
@section('page-title', 'Plot Management — Add PLC')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.plot-management._nav')

        {{-- Add / Edit PLC Card --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-sm font-bold tracking-wide uppercase">
                        {{ $editingPlc ? 'Edit PLC Charge' : 'Add PLC' }}
                    </h2>
                    <p class="text-[11px] text-emerald-100 mt-0.5">Define Preferential Location Charges (e.g. CORNER, PARK FACING, MAIN ROAD)</p>
                </div>
                @if ($editingPlc)
                    <a href="{{ route('admin.plot-management.plc') }}" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-white hover:bg-white/25 transition">
                        + New PLC
                    </a>
                @endif
            </div>

            <form
                method="POST"
                action="{{ $editingPlc ? route('admin.plot-management.plc.update', $editingPlc) : route('admin.plot-management.plc.store') }}"
                class="p-5 space-y-5"
            >
                @csrf
                @if ($editingPlc)
                    @method('PUT')
                @endif

                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label for="plc-name" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC Name <span class="text-rose-600">*</span></label>
                        <input
                            id="plc-name"
                            type="text"
                            name="name"
                            value="{{ old('name', $editingPlc?->name) }}"
                            placeholder="e.g. CORNER, PARK FACING"
                            required
                            class="form-control"
                        >
                        @error('name')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="plc-amount" class="block text-xs font-semibold text-slate-700 mb-1.5">PLC % (Per Sqft / Rate) <span class="text-rose-600">*</span></label>
                        <input
                            id="plc-amount"
                            type="number"
                            step="0.01"
                            min="0"
                            name="amount"
                            value="{{ old('amount', $editingPlc?->amount) }}"
                            placeholder="e.g. 10.00"
                            required
                            class="form-control"
                        >
                        @error('amount')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="plc-type" class="block text-xs font-semibold text-slate-700 mb-1.5">Charge Basis</label>
                        <select id="plc-type" name="charge_type" class="form-control">
                            <option value="PERCENTAGE" @selected(old('charge_type', $editingPlc?->charge_type ?? 'PERCENTAGE') === 'PERCENTAGE')>Percentage (%)</option>
                            <option value="PER_SQFT" @selected(old('charge_type', $editingPlc?->charge_type) === 'PER_SQFT')>Per Sq.Ft (₹)</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">
                        {{ $editingPlc ? 'Update PLC' : 'Submit' }}
                    </button>
                    <a href="{{ route('admin.plot-management.plc') }}" class="btn-danger">
                        Cancel
                    </a>
                </div>
            </form>
        </section>

        {{-- PLC List --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                <h3 class="font-display text-sm font-bold text-[#034F2F]">PLC List ({{ $plcs->count() }})</h3>
                <a href="{{ route('admin.plot-management.projects') }}" class="btn-saffron btn-sm">Next: Add Project →</a>
            </div>
            <div class="p-4">
                <x-ui.table id="plc-list-table" caption="Preferential Location Charges">
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">PLC Name</th>
                            <th scope="col">Amount</th>
                            <th scope="col">Basis</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($plcs as $index => $plc)
                            <tr>
                                <th scope="row">{{ $index + 1 }}</th>
                                <td data-label="PLC Name" class="font-semibold text-[#001935]">{{ $plc->name }}</td>
                                <td data-label="Amount" class="font-semibold text-[#034F2F]">{{ number_format((float) $plc->amount, 2) }}</td>
                                <td data-label="Basis">
                                    <span class="rounded-full bg-[#eaf7f0] px-2.5 py-0.5 text-[11px] font-semibold text-[#034F2F]">
                                        {{ $plc->charge_type === 'PER_SQFT' ? '₹ / Sq.Ft' : '% of Base' }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex items-center gap-2">
                                        <a href="{{ route('admin.plot-management.plc', ['edit' => $plc->id]) }}" class="btn-secondary btn-sm">Edit</a>
                                        <form method="POST" action="{{ route('admin.plot-management.plc.destroy', $plc) }}" onsubmit="return confirm('Delete this PLC?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100 cursor-pointer">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No PLC charges added yet. Use the form above to add e.g. CORNER (10.00).</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </div>
        </section>
    </div>
@endsection
