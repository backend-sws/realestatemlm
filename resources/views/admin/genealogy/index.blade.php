@extends('layouts.admin')

@section('title', 'Genealogy Tree — ' . config('app.name'))
@section('page-title', 'Associate Genealogy & Sponsor Tree')
@section('page-subtitle', 'Expandable hierarchy with search, team counts, and Super Admin circular-safe sponsor override')

@section('content')
    <div class="space-y-8">
        {{-- Search & Filter --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <search>
                <form method="GET" action="{{ route('admin.genealogy.index') }}" class="grid gap-4 sm:grid-cols-3 items-end">
                    <div>
                        <label for="g-search" class="block text-xs font-semibold text-slate-700 mb-1">Search ID, Referral Code, Name or Mobile</label>
                        <input id="g-search" name="search" type="search" value="{{ $search }}" placeholder="e.g. RE-1001" class="form-control">
                    </div>
                    <div>
                        <label for="g-status" class="block text-xs font-semibold text-slate-700 mb-1">Filter by Status / KYC</label>
                        <select id="g-status" name="status" class="form-control">
                            <option value="">All Members</option>
                            <option value="ACTIVE" @selected($statusFilter === 'ACTIVE')>Active</option>
                            <option value="PENDING" @selected($statusFilter === 'PENDING')>Pending KYC</option>
                            <option value="VERIFIED" @selected($statusFilter === 'VERIFIED')>Verified KYC</option>
                        </select>
                    </div>
                    <div class="flex gap-2">
                        <button type="submit" class="rounded-xl bg-slate-900 px-5 py-3 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer min-h-[48px]">Search Tree</button>
                        <a href="{{ route('admin.genealogy.index') }}" class="rounded-xl border border-slate-300 px-4 py-3 text-xs font-semibold text-slate-700 hover:bg-slate-50 flex items-center">Reset</a>
                    </div>
                </form>
            </search>
        </section>

        {{-- Interactive Visual Canvas Tree --}}
        <x-ui.genealogy-canvas
            id="admin-genealogy-canvas"
            :roots="$canvasRoots"
            :title="'Visual Sponsor Hierarchy Tree (' . $totalCount . ' Associates)'"
            subtitle="Drag to pan, scroll or use +/− to zoom, search any ID/name to locate them, or click [-]/[+] to collapse branches."
        />

        {{-- Recursive Expandable List View --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-bold text-slate-900">Sponsor Hierarchy List View ({{ $totalCount }} Associates)</h2>
            </div>

            <div class="space-y-3">
                @forelse ($tree as $node)
                    @include('admin.genealogy.partials.tree-node', ['node' => $node])
                @empty
                    <p class="text-sm text-slate-500">No associates match the selected criteria.</p>
                @endforelse
            </div>
        </section>
    </div>
@endsection
