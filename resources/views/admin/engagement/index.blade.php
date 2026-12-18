@extends('layouts.admin')

@section('title', 'Support Desk & Announcements — ' . config('app.name'))
@section('page-title', 'Support Desk & Portal Announcements')
@section('page-subtitle', 'Resolve associate/customer tickets and publish portal bulletins')

@section('content')
    <div class="space-y-5 w-full">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="Engagement Sections">
                <a href="{{ route('admin.engagement.index', ['tab' => 'tickets']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'tickets' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Support Tickets ({{ $tickets->total() }})
                </a>
                <a href="{{ route('admin.engagement.index', ['tab' => 'announcements']) }}" class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $activeTab === 'announcements' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Announcements ({{ $announcements->total() }})
                </a>
            </nav>

            @if ($activeTab === 'announcements' && auth()->user()->canAccess('module.engagement.create'))
                <button type="button" command="show-modal" commandfor="create-announcement-modal" class="btn-primary btn-sm">
                    + Publish Announcement
                </button>
            @endif
        </div>

        {{-- TAB 1: SUPPORT TICKETS --}}
        @if ($activeTab === 'tickets')
            <section class="space-y-4">
                <x-ui.table id="admin-tickets-table" :caption="'Support Tickets — Associates & Customers (' . $tickets->total() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Ticket No.</th>
                            <th scope="col">Raised By</th>
                            <th scope="col">Subject &amp; Message</th>
                            <th scope="col">Status</th>
                            <th scope="col">Staff Response</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($tickets as $tkt)
                            <tr>
                                <th scope="row">{{ $tkt->ticket_number }}</th>
                                <td data-label="Raised By">
                                    @if ($tkt->associate)
                                        <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-800 mr-1">Associate</span>
                                        {{ $tkt->associate->associate_code }} — {{ $tkt->associate->user?->name }}
                                    @elseif ($tkt->user)
                                        <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-800 mr-1">Customer</span>
                                        {{ $tkt->user->name }} ({{ $tkt->user->mobile }})
                                    @else
                                        —
                                    @endif
                                </td>
                                <td data-label="Message" class="text-xs">
                                    <div class="font-bold text-slate-900">{{ $tkt->subject }} ({{ $tkt->category }})</div>
                                    <div class="text-slate-600 mt-0.5">{{ $tkt->message }}</div>
                                </td>
                                <td data-label="Status">{{ $tkt->status }}</td>
                                <td data-label="Reply">
                                    @if (auth()->user()->canAccess('module.engagement.edit'))
                                        <form method="POST" action="{{ route('admin.engagement.tickets.reply', $tkt) }}" class="flex flex-wrap items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                                @foreach (['OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED'] as $st)
                                                    <option value="{{ $st }}" @selected($tkt->status === $st)>{{ $st }}</option>
                                                @endforeach
                                            </select>
                                            <input name="admin_reply" type="text" required value="{{ $tkt->admin_reply }}" placeholder="Reply message" class="rounded-lg border border-slate-300 px-2 py-1 text-xs w-44">
                                            <button type="submit" class="btn-primary btn-sm">Reply</button>
                                        </form>
                                    @else
                                        {{ $tkt->admin_reply ?? '—' }}
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No support tickets logged yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 3: ANNOUNCEMENTS --}}
        @if ($activeTab === 'announcements')
            <section class="space-y-4">
                <x-ui.table id="admin-announcements-table" :caption="'Portal Announcements (' . $announcements->total() . ')'">
                    <thead>
                        <tr>
                            <th scope="col">Title</th>
                            <th scope="col">Category</th>
                            <th scope="col">Pinned</th>
                            <th scope="col">Status</th>
                            <th scope="col">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($announcements as $ann)
                            <tr>
                                <th scope="row">
                                    <div>{{ $ann->title }}</div>
                                    <div class="text-xs font-normal text-slate-500">{{ $ann->body }}</div>
                                </th>
                                <td data-label="Category">{{ $ann->category }}</td>
                                <td data-label="Pinned">{{ $ann->is_pinned ? 'Pinned' : 'Standard' }}</td>
                                <td data-label="Status">{{ $ann->is_active ? 'Published' : 'Hidden' }}</td>
                                <td data-label="Action">
                                    @if (auth()->user()->canAccess('module.engagement.edit'))
                                        <form method="POST" action="{{ route('admin.engagement.announcements.toggle', $ann) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-secondary btn-sm">{{ $ann->is_active ? 'Unpublish' : 'Publish' }}</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-slate-500 py-8">No announcements published yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        <x-ui.modal id="create-announcement-modal" title="Publish Associate Portal Announcement">
            <form method="POST" action="{{ route('admin.engagement.announcements.store') }}" class="space-y-4">
                @csrf
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Title *</label>
                        <input name="title" type="text" required class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Category *</label>
                        <select name="category" class="form-control" required>
                            <option value="GENERAL">GENERAL</option>
                            <option value="LAUNCH">LAUNCH</option>
                            <option value="POLICY">POLICY</option>
                            <option value="REWARD">REWARD</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Message *</label>
                    <textarea name="body" rows="3" required class="form-control"></textarea>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold text-slate-700">
                    <input type="checkbox" name="is_pinned" value="1" class="h-4 w-4 accent-emerald-800"> Pin to top of Associate Dashboard
                </label>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">Publish Announcement</button>
                </div>
            </form>
        </x-ui.modal>
    </div>
@endsection
