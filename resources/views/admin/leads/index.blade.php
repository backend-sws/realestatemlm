@extends('layouts.admin')

@section('title', 'CRM Leads & Site Visits — ' . config('app.name'))
@section('page-title', 'CRM Leads, Duplicate Conflicts & Site Visits')
@section('page-subtitle', 'Focused workspace for lead capture, duplicate resolution, and guided site visit scheduling')

@section('content')
    @php
        $activeTab = in_array(request()->string('tab')->toString(), ['leads', 'visits', 'duplicates'], true)
            ? request()->string('tab')->toString()
            : 'leads';
    @endphp

    <div class="space-y-5 w-full">
        {{-- Top Sub-Page Navigation Bar & Quick Create Buttons --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="CRM Sections">
                <a
                    href="{{ route('admin.leads.index', ['tab' => 'leads']) }}"
                    class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'leads' ? 'bg-violet-100 text-violet-950 border border-violet-200' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Leads Directory ({{ $leads->total() }})
                </a>
                <a
                    href="{{ route('admin.leads.index', ['tab' => 'visits']) }}"
                    class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'visits' ? 'bg-violet-100 text-violet-950 border border-violet-200' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Site Visits Schedule ({{ $siteVisits->total() }})
                </a>
                <a
                    href="{{ route('admin.leads.index', ['tab' => 'duplicates']) }}"
                    class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'duplicates' ? 'bg-amber-100 text-amber-950 border border-amber-300' : 'text-slate-600 hover:bg-slate-100' }}"
                >
                    Duplicate Conflicts ({{ $duplicateLeads->count() }})
                </a>
            </nav>

            @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                <div class="flex items-center gap-2">
                    @if ($activeTab === 'visits')
                        <button type="button" command="show-modal" commandfor="schedule-visit-modal" class="btn-primary btn-sm">
                            + Schedule Site Visit
                        </button>
                    @else
                        <button type="button" command="show-modal" commandfor="create-lead-modal" class="btn-primary btn-sm">
                            + Add New Lead
                        </button>
                    @endif
                </div>
            @endif
        </div>

        {{-- TAB 1: LEADS DIRECTORY --}}
        @if ($activeTab === 'leads')
            <search class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs">
                <form method="GET" action="{{ route('admin.leads.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4 items-end">
                    <input type="hidden" name="tab" value="leads">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Search Name / Mobile / Email / City</label>
                        <input type="search" name="search" value="{{ $search }}" placeholder="9876543210, Rahul, Patna..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Lead Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Statuses</option>
                            @foreach (['NEW', 'CONTACTED', 'SITE_VISIT_SCHEDULED', 'NEGOTIATION', 'CONVERTED', 'DUPLICATE_PENDING', 'CLOSED'] as $st)
                                <option value="{{ $st }}" @selected($statusFilter === $st)>{{ $st }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Interested Project</label>
                        <select name="project_id" class="form-control">
                            <option value="">All Projects</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected($projectFilter === $project->id)>{{ $project->project_code }} — {{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-primary">Filter</button>
                        <a href="{{ route('admin.leads.index', ['tab' => 'leads']) }}" class="btn-secondary">Reset</a>
                    </div>
                </form>
            </search>

            <section class="space-y-4">
                <x-ui.table id="leads-table" :caption="'CRM Leads (' . $leads->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Customer & City</th>
                            <th scope="col">Normalized Mobile / Email</th>
                            <th scope="col">Owner Associate</th>
                            <th scope="col">Project & Source</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($leads as $lead)
                            <tr>
                                <th scope="row">#{{ $lead->id }}</th>
                                <td data-label="Customer">
                                    <div class="font-semibold text-slate-900">{{ $lead->name }}</div>
                                    @if ($lead->city)
                                        <div class="text-xs text-slate-500">{{ $lead->city }}</div>
                                    @endif
                                </td>
                                <td data-label="Contact">
                                    <div class="font-mono text-xs">{{ $lead->normalized_mobile }}</div>
                                    @if ($lead->normalized_email)
                                        <div class="text-xs text-slate-500">{{ $lead->normalized_email }}</div>
                                    @endif
                                </td>
                                <td data-label="Owner">{{ $lead->ownerAssociate?->associate_code ?? 'Admin' }}</td>
                                <td data-label="Project">
                                    <div>{{ $lead->interestedProject?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $lead->source }}</div>
                                </td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $lead->status === 'DUPLICATE_PENDING' ? 'bg-amber-100 text-amber-900' : ($lead->status === 'CONVERTED' ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-800') }}">
                                        {{ $lead->status }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                                        <button type="button" command="show-modal" commandfor="edit-lead-{{ $lead->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                    @else
                                        —
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-slate-500 py-8">No leads matched your filters. Click <strong>+ Add New Lead</strong> to create one.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($leads->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                        {{ $leads->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 2: SITE VISITS --}}
        @if ($activeTab === 'visits')
            <section class="space-y-4">
                <x-ui.table id="site-visits-table" :caption="'Scheduled Site Visits (' . $siteVisits->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">ID</th>
                            <th scope="col">Lead & Project</th>
                            <th scope="col">Assigned Associate</th>
                            <th scope="col">Scheduled At</th>
                            <th scope="col">Outcome & Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($siteVisits as $visit)
                            <tr>
                                <th scope="row">#{{ $visit->id }}</th>
                                <td data-label="Lead & Project">
                                    <div class="font-semibold text-slate-900">{{ $visit->lead?->name ?? 'Lead #' . $visit->lead_id }}</div>
                                    <div class="text-xs text-slate-500">{{ $visit->project?->name ?? '—' }}</div>
                                </td>
                                <td data-label="Associate">{{ $visit->assignedAssociate?->associate_code ?? 'Unassigned' }}</td>
                                <td data-label="Scheduled" class="text-xs font-mono">{{ $visit->scheduled_at?->format('d M Y, H:i') }}</td>
                                <td data-label="Outcome">
                                    @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                                        <form method="POST" action="{{ route('admin.site-visits.update', $visit) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="visits">
                                            <select name="outcome" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                                @foreach (['SCHEDULED', 'COMPLETED', 'INTERESTED', 'NOT_INTERESTED', 'NO_SHOW'] as $oc)
                                                    <option value="{{ $oc }}" @selected($visit->outcome === $oc)>{{ $oc }}</option>
                                                @endforeach
                                            </select>
                                            <input type="text" name="notes" value="{{ $visit->notes }}" placeholder="Visit remarks" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs w-44">
                                            <button type="submit" class="btn-secondary btn-sm">Update</button>
                                        </form>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold">{{ $visit->outcome }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No site visits scheduled yet. Click <strong>+ Schedule Site Visit</strong> to create one.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($siteVisits->hasPages())
                    <div class="rounded-2xl border border-slate-200 bg-white px-5 py-3 shadow-sm">
                        {{ $siteVisits->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 3: DUPLICATE CONFLICTS --}}
        @if ($activeTab === 'duplicates')
            <section class="rounded-2xl border border-amber-200 bg-amber-50/70 p-6 space-y-4">
                <div>
                    <h2 class="text-base font-bold text-amber-950">Duplicate Lead Conflict Queue ({{ $duplicateLeads->count() }})</h2>
                    <p class="text-xs text-amber-800">Leads flagged for matching normalized mobile or email against an existing active record.</p>
                </div>

                @if ($duplicateLeads->isNotEmpty() && auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                    <div class="space-y-3">
                        @foreach ($duplicateLeads as $dup)
                            <form method="POST" action="{{ route('admin.leads.resolve-duplicate', $dup) }}" class="grid gap-3 sm:grid-cols-5 items-end bg-white p-4 rounded-xl border border-amber-200">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="redirect_tab" value="duplicates">
                                <div class="text-xs">
                                    <div class="font-bold text-slate-900">#{{ $dup->id }} {{ $dup->name }} ({{ $dup->normalized_mobile }})</div>
                                    <div class="text-amber-800">Matches Original Lead #{{ $dup->duplicate_of_lead_id }}</div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Resolution *</label>
                                    <select name="decision" class="form-control" required>
                                        <option value="ASSIGN_OWNER">Assign Owner & Activate</option>
                                        <option value="MERGE_CLOSE">Merge / Close Duplicate</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Winning Associate</label>
                                    <select name="winning_associate_id" class="form-control">
                                        <option value="">Keep Existing</option>
                                        @foreach ($associates as $assoc)
                                            <option value="{{ $assoc->id }}">{{ $assoc->associate_code }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Resolution Notes *</label>
                                    <input name="resolution_notes" type="text" required placeholder="First-touch verified" class="form-control">
                                </div>
                                <button type="submit" class="btn-primary">Resolve</button>
                            </form>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-xl bg-white border border-amber-200 p-8 text-center text-sm text-slate-500">
                        Zero pending duplicate conflicts right now.
                    </div>
                @endif
            </section>
        @endif

        {{-- Create New Lead Modal --}}
        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
            <x-ui.modal id="create-lead-modal" title="Create New Lead (Automatic Duplicate Detection)">
                <form method="POST" action="{{ route('admin.leads.store') }}" class="space-y-4" data-validate>
                    @csrf
                    <input type="hidden" name="redirect_tab" value="leads">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Name *</label>
                            <input name="name" type="text" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                            <input name="mobile" type="text" inputmode="numeric" required placeholder="+91 9876543210" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                            <input name="email" type="email" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Lead Source *</label>
                            <input name="source" type="text" value="WALK_IN" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Interested Project</label>
                            <select name="interested_project_id" class="form-control">
                                <option value="">Any Project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->project_code }} — {{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Associate</label>
                            <select name="owner_associate_id" class="form-control">
                                <option value="">Unassigned / Admin</option>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}">{{ $assoc->associate_code }} — {{ $assoc->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                        <input type="checkbox" name="consent_given" value="1" checked required class="h-4 w-4 accent-emerald-800">
                        <span>Customer Consent Confirmed</span>
                    </label>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">+ Add Lead</button>
                    </div>
                </form>
            </x-ui.modal>

            <x-ui.modal id="schedule-visit-modal" title="Schedule Guided Site Visit">
                <form method="POST" action="{{ route('admin.site-visits.store') }}" class="space-y-4" data-validate>
                    @csrf
                    <input type="hidden" name="redirect_tab" value="visits">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Lead *</label>
                            <select name="lead_id" class="form-control" required>
                                @foreach ($leads as $lead)
                                    <option value="{{ $lead->id }}">#{{ $lead->id }} — {{ $lead->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Project *</label>
                            <select name="project_id" class="form-control" required>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}">{{ $project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Assigned Associate</label>
                            <select name="assigned_associate_id" class="form-control">
                                <option value="">Unassigned</option>
                                @foreach ($associates as $assoc)
                                    <option value="{{ $assoc->id }}">{{ $assoc->associate_code }} — {{ $assoc->user?->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Visit Date/Time *</label>
                            <input name="scheduled_at" type="datetime-local" required class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Confirm Schedule</button>
                    </div>
                </form>
            </x-ui.modal>

            @foreach ($leads as $lead)
                <x-ui.modal id="edit-lead-{{ $lead->id }}" :title="'Edit Lead #' . $lead->id . ' — ' . $lead->name">
                    <form method="POST" action="{{ route('admin.leads.update', $lead) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="redirect_tab" value="leads">
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Name *</label>
                                <input type="text" name="name" value="{{ $lead->name }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Mobile *</label>
                                <input type="text" name="mobile" value="{{ $lead->normalized_mobile }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Email</label>
                                <input type="email" name="email" value="{{ $lead->normalized_email }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">City</label>
                                <input type="text" name="city" value="{{ $lead->city }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Budget (₹)</label>
                                <input type="number" step="0.01" name="budget" value="{{ $lead->budget }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Source *</label>
                                <input type="text" name="source" value="{{ $lead->source }}" required class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Interested Project</label>
                                <select name="interested_project_id" class="form-control">
                                    <option value="">Any Project</option>
                                    @foreach ($projects as $project)
                                        <option value="{{ $project->id }}" @selected($lead->interested_project_id === $project->id)>{{ $project->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Owner Associate</label>
                                <select name="owner_associate_id" class="form-control">
                                    <option value="">Unassigned / Admin</option>
                                    @foreach ($associates as $assoc)
                                        <option value="{{ $assoc->id }}" @selected($lead->owner_associate_id === $assoc->id)>{{ $assoc->associate_code }} — {{ $assoc->user?->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Status *</label>
                                <select name="status" class="form-control" required>
                                    @foreach (['NEW', 'CONTACTED', 'SITE_VISIT_SCHEDULED', 'NEGOTIATION', 'CONVERTED', 'DUPLICATE_PENDING', 'CLOSED'] as $st)
                                        <option value="{{ $st }}" @selected($lead->status === $st)>{{ $st }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn-primary">Update Lead</button>
                        </div>
                    </form>
                </x-ui.modal>
            @endforeach
        @endif
    </div>
@endsection
