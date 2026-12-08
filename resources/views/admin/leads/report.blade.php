@extends('layouts.admin')

@section('title', 'Lead Report — ' . config('app.name'))
@section('page-title', 'Lead Report')

@section('content')
    <div class="space-y-6 w-full">
        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3 flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-800">Search Criteria</h2>
                <a href="{{ route('admin.leads.create') }}" class="btn-primary btn-sm">+ Add Lead</a>
            </div>
            <form method="GET" action="{{ route('admin.leads.report') }}" class="p-6 space-y-4">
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
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Lead Date</label>
                        <input name="from_lead_date" type="date" value="{{ request('from_lead_date') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Lead Date</label>
                        <input name="to_lead_date" type="date" value="{{ request('to_lead_date') }}" class="form-control">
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
                    <a href="{{ route('admin.leads.report') }}" class="btn-danger">Cancel</a>
                    <a href="{{ route('admin.leads.report', array_merge(request()->query(), ['export' => 'csv'])) }}" class="rounded-lg bg-amber-500 hover:bg-amber-600 px-4 py-2 text-xs font-bold text-white transition">Export</a>
                </div>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
            <div class="bg-slate-100 border-b border-slate-200 px-6 py-3">
                <h2 class="text-sm font-bold text-slate-800">Lead List ({{ $leads->total() }})</h2>
            </div>
            <div class="p-5 overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50 text-slate-700 font-semibold">
                        <tr>
                            <th class="px-3 py-2.5 text-left">#</th>
                            <th class="px-3 py-2.5 text-left">Status</th>
                            <th class="px-3 py-2.5 text-left">Category</th>
                            <th class="px-3 py-2.5 text-left">Name</th>
                            <th class="px-3 py-2.5 text-left">Contact No</th>
                            <th class="px-3 py-2.5 text-left">Email</th>
                            <th class="px-3 py-2.5 text-left">Lead Date</th>
                            <th class="px-3 py-2.5 text-left">Followup Date</th>
                            <th class="px-3 py-2.5 text-left">Next Followup Date</th>
                            <th class="px-3 py-2.5 text-left">Remark</th>
                            <th class="px-3 py-2.5 text-left">Entry Date</th>
                            <th class="px-3 py-2.5 text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 bg-white">
                        @forelse ($leads as $lead)
                            @php
                                $prio = $lead->priority ?? 'Medium';
                                $prioBadge = $prio === 'High' ? 'bg-amber-500 text-white' : ($prio === 'Low' ? 'bg-rose-600 text-white' : 'bg-sky-600 text-white');
                            @endphp
                            <tr class="hover:bg-slate-50">
                                <td class="px-3 py-2.5 font-medium">{{ ($leads->currentPage() - 1) * $leads->perPage() + $loop->iteration }}</td>
                                <td class="px-3 py-2.5">
                                    <span class="inline-block rounded px-2 py-0.5 text-[10px] font-bold {{ $prioBadge }}">{{ $prio }}</span>
                                    <div class="text-[10px] text-slate-500 mt-0.5">{{ $lead->status }}</div>
                                </td>
                                <td class="px-3 py-2.5">{{ $lead->category?->name ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-semibold text-slate-900">{{ $lead->name }}</td>
                                <td class="px-3 py-2.5 font-mono text-sky-700">{{ $lead->mobile }}</td>
                                <td class="px-3 py-2.5 text-slate-600">{{ $lead->email ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $lead->lead_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $lead->follow_up_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono">{{ $lead->next_follow_up_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-3 py-2.5 max-w-[200px] truncate" title="{{ $lead->remark }}">{{ $lead->remark ?? '—' }}</td>
                                <td class="px-3 py-2.5 font-mono text-slate-500">{{ $lead->created_at?->format('d/m/Y') }}</td>
                                <td class="px-3 py-2.5 text-center whitespace-nowrap space-y-1">
                                    <button type="button" command="show-modal" commandfor="edit-lead-row-{{ $lead->id }}" style="background-color: #0284c7;" class="block w-full rounded px-2.5 py-1 text-[11px] font-semibold text-white hover:opacity-90 cursor-pointer">
                                        Edit
                                    </button>
                                    <button type="button" command="show-modal" commandfor="followup-lead-{{ $lead->id }}" class="block w-full rounded bg-slate-800 px-2.5 py-1 text-[11px] font-semibold text-white hover:bg-slate-900 cursor-pointer">
                                        Follow Up
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="px-3 py-8 text-center text-slate-500">No leads matched your search criteria.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <div class="mt-4">
                    {{ $leads->links() }}
                </div>
            </div>
        </section>
    </div>

    @foreach ($leads as $lead)
        <x-ui.modal id="edit-lead-row-{{ $lead->id }}" :title="'Edit Lead — ' . $lead->name">
            <form method="POST" action="{{ route('admin.leads.manage.update', $lead) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Name *</label>
                        <input name="name" type="text" value="{{ $lead->name }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Contact No *</label>
                        <input name="mobile" type="text" value="{{ $lead->mobile }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                        <input name="email" type="email" value="{{ $lead->email }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Category</label>
                        <select name="lead_category_id" class="form-control">
                            <option value="">Select Category</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected($lead->lead_category_id === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status</label>
                        <select name="status" class="form-control">
                            @foreach (['NEW', 'CONTACTED', 'QUALIFIED', 'CONVERTED', 'CLOSED'] as $st)
                                <option value="{{ $st }}" @selected($lead->status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Priority</label>
                        <select name="priority" class="form-control">
                            @foreach (['Low', 'Medium', 'High'] as $pr)
                                <option value="{{ $pr }}" @selected(($lead->priority ?? 'Medium') === $pr)>{{ $pr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Follow Up Date</label>
                        <input name="follow_up_date" type="date" value="{{ $lead->follow_up_date?->format('Y-m-d') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Next Follow Up Date</label>
                        <input name="next_follow_up_date" type="date" value="{{ $lead->next_follow_up_date?->format('Y-m-d') }}" class="form-control">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Remark</label>
                        <textarea name="remark" rows="2" class="form-control">{{ $lead->remark }}</textarea>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Save Lead</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="followup-lead-{{ $lead->id }}" :title="'Log Follow Up — ' . $lead->name">
            <form method="POST" action="{{ route('admin.leads.follow-up.store', $lead) }}" class="space-y-4">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Follow Up Date *</label>
                        <input name="follow_up_date" type="date" value="{{ now()->toDateString() }}" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Next Follow Up Date</label>
                        <input name="next_follow_up_date" type="date" value="{{ $lead->next_follow_up_date?->format('Y-m-d') }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                        <select name="status" class="form-control" required>
                            @foreach (['NEW', 'CONTACTED', 'QUALIFIED', 'CONVERTED', 'CLOSED'] as $st)
                                <option value="{{ $st }}" @selected($lead->status === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Priority *</label>
                        <select name="priority" class="form-control" required>
                            @foreach (['Low', 'Medium', 'High'] as $pr)
                                <option value="{{ $pr }}" @selected(($lead->priority ?? 'Medium') === $pr)>{{ $pr }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Remark</label>
                        <textarea name="remark" rows="3" placeholder="Conversation summary..." class="form-control">{{ $lead->remark }}</textarea>
                    </div>
                </div>
                <div class="flex justify-end">
                    <button type="submit" class="btn-primary">Save Follow Up</button>
                </div>
            </form>
        </x-ui.modal>
    @endforeach
@endsection
