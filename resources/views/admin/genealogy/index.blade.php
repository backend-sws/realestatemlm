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

        {{-- Super Admin Sponsor Override Form --}}
        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin))
            <section class="rounded-2xl border border-amber-200 bg-amber-50/60 p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Super Admin Sponsor Override (Circular-Safe &amp; Audited)</h2>
                    <p class="text-xs text-slate-600">Self-sponsorship and circular team links are automatically prevented.</p>
                </div>

                <form method="POST" action="{{ route('admin.genealogy.change-sponsor') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Associate *</label>
                        <select name="associate_id" class="form-control" required>
                            @foreach ($allAssociates as $item)
                                <option value="{{ $item->id }}">{{ $item->associate_code }} — {{ $item->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">New Sponsor</label>
                        <select name="new_sponsor_id" class="form-control">
                            <option value="">Company Root (No Sponsor)</option>
                            @foreach ($allAssociates as $item)
                                <option value="{{ $item->id }}">{{ $item->associate_code }} — {{ $item->user?->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Audit Reason *</label>
                        <input name="reason" type="text" required placeholder="Mandatory written reason" class="form-control">
                    </div>
                    <button type="submit" class="rounded-xl bg-slate-900 px-4 py-3 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer min-h-[48px]">
                        Update Sponsor
                    </button>
                </form>
            </section>
        @endif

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
