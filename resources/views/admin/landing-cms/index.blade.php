@extends('layouts.admin')

@section('title', 'Landing CMS & Inquiries — ' . config('app.name'))
@section('page-title', 'Dynamic Landing Page CMS & Inquiries')
@section('page-subtitle', 'Control plot corridors, form dropdowns, hero copy, gallery, testimonials, FAQs, and callback leads')

@section('content')
    <div class="space-y-10">
        {{-- 1. Plot Corridors (Feeds Plot Areas + Inquiry Dropdown) --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-100 pb-4">
                <div>
                    <h2 class="text-lg font-bold text-slate-900">1. Plot Areas / Corridors (Dynamic Form Dropdown)</h2>
                    <p class="text-xs text-slate-600">Every active corridor here appears on the Landing Page AND inside the Plot Finder / Callback Inquiry dropdowns.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('admin.landing-cms.corridors.store') }}" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5 items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <div>
                    <label for="c-name" class="block text-xs font-semibold text-slate-700 mb-1">Corridor Name *</label>
                    <input id="c-name" name="name" type="text" required placeholder="e.g. West Tech Park" class="form-control">
                </div>
                <div>
                    <label for="c-tag" class="block text-xs font-semibold text-slate-700 mb-1">Badge Tag *</label>
                    <input id="c-tag" name="tag" type="text" required placeholder="e.g. High Growth" class="form-control">
                </div>
                <div>
                    <label for="c-size" class="block text-xs font-semibold text-slate-700 mb-1">Size Range *</label>
                    <input id="c-size" name="size_range_label" type="text" required placeholder="1,000 – 2,000 sq.ft" class="form-control">
                </div>
                <div>
                    <label for="c-desc" class="block text-xs font-semibold text-slate-700 mb-1">Short Description *</label>
                    <input id="c-desc" name="description" type="text" required placeholder="40ft paved avenues & clear titles" class="form-control">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-900 px-4 py-3 text-xs font-bold text-white hover:bg-emerald-950 cursor-pointer min-h-[48px]">
                    + Add Corridor
                </button>
            </form>

            <x-ui.table id="cms-corridors-table" caption="Configured Plot Corridors">
                <thead>
                    <tr>
                        <th scope="col">Corridor</th>
                        <th scope="col">Tag</th>
                        <th scope="col">Size Range</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($corridors as $corridor)
                        <tr>
                            <th scope="row">{{ $corridor->name }}</th>
                            <td data-label="Tag">{{ $corridor->tag }}</td>
                            <td data-label="Size Range">{{ $corridor->size_range_label }}</td>
                            <td data-label="Status">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $corridor->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $corridor->is_active ? 'Active' : 'Hidden' }}
                                </span>
                            </td>
                            <td data-label="Action">
                                <form method="POST" action="{{ route('admin.landing-cms.corridors.toggle', $corridor) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                                        {{ $corridor->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        </section>

        {{-- 2. Dynamic Form Dropdown Options --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">2. Inquiry &amp; Plot Finder Dropdown Options</h2>
                <p class="text-xs text-slate-600">Manage Plot Dimension, Advisory Intent, and Inquiry Type options displayed on the Landing Page forms.</p>
            </div>

            <form method="POST" action="{{ route('admin.landing-cms.options.store') }}" class="grid gap-4 sm:grid-cols-4 items-end bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <div>
                    <label for="o-group" class="block text-xs font-semibold text-slate-700 mb-1">Dropdown Group *</label>
                    <select id="o-group" name="group_key" class="form-control" required>
                        <option value="plot_dimension">Plot Dimension</option>
                        <option value="advisory_intent">Advisory Intent</option>
                        <option value="inquiry_type">Inquiry Type</option>
                    </select>
                </div>
                <div>
                    <label for="o-label" class="block text-xs font-semibold text-slate-700 mb-1">Display Label *</label>
                    <input id="o-label" name="label" type="text" required placeholder="e.g. 2,400 – 3,600 sq.ft" class="form-control">
                </div>
                <div>
                    <label for="o-value" class="block text-xs font-semibold text-slate-700 mb-1">Key Value (Optional)</label>
                    <input id="o-value" name="value" type="text" placeholder="e.g. 2400-3600" class="form-control">
                </div>
                <button type="submit" class="rounded-lg bg-emerald-900 px-4 py-3 text-xs font-bold text-white hover:bg-emerald-950 cursor-pointer min-h-[48px]">
                    + Add Option
                </button>
            </form>

            <x-ui.table id="cms-options-table" caption="Active & Inactive Form Dropdown Options">
                <thead>
                    <tr>
                        <th scope="col">Group</th>
                        <th scope="col">Label</th>
                        <th scope="col">Value</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($formOptions as $opt)
                        <tr>
                            <th scope="row">{{ $opt->group_key }}</th>
                            <td data-label="Label">{{ $opt->label }}</td>
                            <td data-label="Value"><span class="font-mono text-xs">{{ $opt->value }}</span></td>
                            <td data-label="Status">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $opt->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $opt->is_active ? 'Active' : 'Disabled' }}
                                </span>
                            </td>
                            <td data-label="Action">
                                <form method="POST" action="{{ route('admin.landing-cms.options.toggle', $opt) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                                        {{ $opt->is_active ? 'Disable' : 'Enable' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        </section>

        {{-- 3. Editable Section Texts --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">3. Editable Landing Copy (Hero, Advisory Desk, Spotlight &amp; Footer)</h2>
            </div>

            <div class="grid gap-6 lg:grid-cols-2">
                @foreach ($contents as $content)
                    <form method="POST" action="{{ route('admin.landing-cms.contents.update', $content) }}" class="rounded-xl border border-slate-200 bg-slate-50 p-5 space-y-3">
                        @csrf
                        @method('PUT')
                        <div class="text-xs font-bold uppercase tracking-wider text-emerald-900">Section: {{ $content->section_key }}</div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Eyebrow</label>
                                <input name="eyebrow" type="text" value="{{ $content->eyebrow }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Title *</label>
                                <input name="title" type="text" value="{{ $content->title }}" required class="form-control">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Body Copy</label>
                            <textarea name="body" rows="2" class="form-control">{{ $content->body }}</textarea>
                        </div>
                        <div class="grid sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">CTA Label</label>
                                <input name="cta_label" type="text" value="{{ $content->cta_label }}" class="form-control">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">CTA URL</label>
                                <input name="cta_url" type="text" value="{{ $content->cta_url }}" class="form-control">
                            </div>
                        </div>
                        <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-bold text-white hover:bg-slate-800 cursor-pointer">
                            Save {{ $content->section_key }}
                        </button>
                    </form>
                @endforeach
            </div>
        </section>

        {{-- 4. Featured Projects, Gallery, Testimonials & FAQs --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
            <div>
                <h2 class="text-lg font-bold text-slate-900">4. Featured Projects, Gallery, Testimonials &amp; FAQs</h2>
            </div>

            <form method="POST" action="{{ route('admin.landing-cms.media.store') }}" enctype="multipart/form-data" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 bg-slate-50 p-4 rounded-xl border border-slate-200">
                @csrf
                <div>
                    <label for="m-type" class="block text-xs font-semibold text-slate-700 mb-1">Type *</label>
                    <select id="m-type" name="type" class="form-control" required>
                        <option value="featured_project">Featured Project</option>
                        <option value="gallery">Photo Gallery</option>
                        <option value="testimonial">Testimonial</option>
                        <option value="faq">FAQ Item</option>
                    </select>
                </div>
                <div>
                    <label for="m-title" class="block text-xs font-semibold text-slate-700 mb-1">Title / Name / Question *</label>
                    <input id="m-title" name="title" type="text" required class="form-control">
                </div>
                <div>
                    <label for="m-sub" class="block text-xs font-semibold text-slate-700 mb-1">Subtitle / Location / Role</label>
                    <input id="m-sub" name="subtitle" type="text" class="form-control">
                </div>
                <div class="sm:col-span-2">
                    <label for="m-body" class="block text-xs font-semibold text-slate-700 mb-1">Description / Quote / Answer</label>
                    <input id="m-body" name="body" type="text" class="form-control">
                </div>
                <div>
                    <label for="m-file" class="block text-xs font-semibold text-slate-700 mb-1">Upload Image (Optional)</label>
                    <input id="m-file" name="image_file" type="file" accept="image/*" class="form-control">
                </div>
                <div>
                    <label for="m-rating" class="block text-xs font-semibold text-slate-700 mb-1">Rating (1–5 for Reviews)</label>
                    <input id="m-rating" name="rating" type="number" min="1" max="5" class="form-control">
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full rounded-lg bg-emerald-900 px-4 py-3 text-xs font-bold text-white hover:bg-emerald-950 cursor-pointer min-h-[48px]">
                        + Add Landing Item
                    </button>
                </div>
            </form>

            <x-ui.table id="cms-media-table" caption="Dynamic Landing Items">
                <thead>
                    <tr>
                        <th scope="col">Type</th>
                        <th scope="col">Title</th>
                        <th scope="col">Subtitle</th>
                        <th scope="col">Status</th>
                        <th scope="col">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($mediaItems as $item)
                        <tr>
                            <th scope="row">{{ $item->type }}</th>
                            <td data-label="Title">{{ $item->title }}</td>
                            <td data-label="Subtitle">{{ $item->subtitle ?? '—' }}</td>
                            <td data-label="Status">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $item->is_active ? 'Visible' : 'Hidden' }}
                                </span>
                            </td>
                            <td data-label="Action">
                                <form method="POST" action="{{ route('admin.landing-cms.media.toggle', $item) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded border border-slate-300 px-3 py-1 text-xs font-semibold hover:bg-slate-100 cursor-pointer">
                                        {{ $item->is_active ? 'Hide' : 'Show' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </x-ui.table>
        </section>

        {{-- 5. Callback Inquiries Inbox --}}
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div>
                <h2 class="text-lg font-bold text-slate-900">5. Public Callback &amp; Site-Visit Inquiries</h2>
                <p class="text-xs text-slate-600">Submitted from the Landing Page callback form.</p>
            </div>

            <x-ui.table id="cms-inquiries-table" caption="Recent Landing Page Inquiries">
                <thead>
                    <tr>
                        <th scope="col">Name</th>
                        <th scope="col">Mobile</th>
                        <th scope="col">Corridor</th>
                        <th scope="col">Type / Size</th>
                        <th scope="col">Status</th>
                        <th scope="col">Update</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($inquiries as $inq)
                        <tr>
                            <th scope="row">{{ $inq->full_name }}</th>
                            <td data-label="Mobile">{{ $inq->normalized_mobile }}</td>
                            <td data-label="Corridor">{{ $inq->preferred_area }}</td>
                            <td data-label="Type / Size">{{ $inq->inquiry_type }} {{ $inq->plot_dimension ? '(' . $inq->plot_dimension . ')' : '' }}</td>
                            <td data-label="Status">{{ $inq->status }}</td>
                            <td data-label="Update">
                                <form method="POST" action="{{ route('admin.landing-cms.inquiries.update', $inq) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="status" class="rounded border border-slate-300 px-2 py-1 text-xs">
                                        <option value="NEW" @selected($inq->status === 'NEW')>NEW</option>
                                        <option value="CONTACTED" @selected($inq->status === 'CONTACTED')>CONTACTED</option>
                                        <option value="ARCHIVED" @selected($inq->status === 'ARCHIVED')>ARCHIVED</option>
                                    </select>
                                    <button type="submit" class="rounded bg-slate-900 px-2.5 py-1 text-xs font-semibold text-white cursor-pointer">Save</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-slate-500 py-6">No inquiries submitted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>
        </section>
    </div>
@endsection
