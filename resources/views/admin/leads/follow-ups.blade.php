@extends('layouts.admin')

@section('title', 'Follow-Up Report — ' . config('app.name'))
@section('page-title', 'Follow-Up Report')

@section('content')
    <div class="space-y-6 w-full">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Search Criteria</h2>
            </div>
            <form method="GET" action="{{ route('admin.leads.follow-ups') }}" class="p-6 space-y-4">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Name</label>
                        <input name="name" type="text" value="{{ request('name') }}" placeholder="Lead Name" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contact No</label>
                        <input name="contact" type="text" value="{{ request('contact') }}" placeholder="Mobile Number" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Category</label>
                        <select name="category_id" class="form-control">
                            <option value="">Select Category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Select Status</label>
                        <select name="status" class="form-control">
                            <option value="">Select Status</option>
                            @foreach (['NEW', 'CONTACTED', 'QUALIFIED', 'CONVERTED', 'CLOSED'] as $st)
                                <option value="{{ $st }}" @selected(request('status') === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Follow Up Date</label>
                        <input name="from_follow_up_date" type="date" value="{{ request('from_follow_up_date') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Follow Up</label>
                        <input name="to_follow_up_date" type="date" value="{{ request('to_follow_up_date') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Next Follow Up Date</label>
                        <input name="from_next_follow_up_date" type="date" value="{{ request('from_next_follow_up_date') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Next Follow Up</label>
                        <input name="to_next_follow_up_date" type="date" value="{{ request('to_next_follow_up_date') }}" class="form-control">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 pt-2">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.leads.follow-ups') }}" class="btn-danger">Cancel</a>
                    <a href="{{ route('admin.leads.follow-ups', array_merge(request()->query(), ['export' => 'csv'])) }}" class="rounded-lg bg-amber-500 hover:bg-amber-600 px-4 py-2 text-xs font-bold text-white transition">Export</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Follow-Up List ({{ $followUps->total() }})</h2>
            </div>
            <div class="p-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5 text-left">#</th>
                            <th class="px-3 py-2.5 text-left">Status</th>
                            <th class="px-3 py-2.5 text-left">Category</th>
                            <th class="px-3 py-2.5 text-left">Lead Name</th>
                            <th class="px-3 py-2.5 text-left">Contact No</th>
                            <th class="px-3 py-2.5 text-left">Followup Date</th>
                            <th class="px-3 py-2.5 text-left">Next Followup Date</th>
                            <th class="px-3 py-2.5 text-left">Remark</th>
                            <th class="px-3 py-2.5 text-left">Logged By</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($followUps as $fu)
                            @php
                                $prio = $fu->priority ?? 'Medium';
                                $prioBadge = $prio === 'High' ? 'bg-amber-500 text-white' : ($prio === 'Low' ? 'bg-rose-600 text-white' : 'bg-sky-600 text-white');
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-medium">{{ ($followUps->currentPage() - 1) * $followUps->perPage() + $loop->iteration }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-block rounded px-2 py-0.5 text-[10px] font-bold {{ $prioBadge }}">{{ $prio }}</span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $fu->status }}</div>
                                </td>
                                <td class="px-3 py-2.5">{{ $fu->lead?->category?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $fu->lead?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono text-sky-700">{{ $fu->lead?->mobile ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $fu->follow_up_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $fu->next_follow_up_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2.5">{{ $fu->remark ?? '—' }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $fu->creator?->name ?? 'System' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-3 py-8 text-center text-slate-500">No follow-up entries recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $followUps->links() }}
                </div>
            </div>
        </section>
    </div>
@endsection
