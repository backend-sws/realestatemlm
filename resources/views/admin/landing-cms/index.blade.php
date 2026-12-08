@extends('layouts.admin')

@section('title', 'Website & Landing CMS — ' . config('app.name'))
@section('page-title', 'Dynamic Website CMS & Inquiries')
@section('page-subtitle', 'Focused tabs to manage corridors, form dropdowns, hero copy, gallery items, and public callback inquiries')

@section('content')
    @php
        $activeTab = in_array(request()->string('tab')->toString(), ['branding', 'corridors', 'options', 'content', 'media', 'inquiries'], true)
            ? request()->string('tab')->toString()
            : 'corridors';
    @endphp

    <div class="space-y-5 w-full">
        {{-- Top CMS Sub-Page Navigation Bar --}}
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-2xs">
            <nav class="flex flex-wrap items-center gap-2" aria-label="CMS Sections">
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'branding']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'branding' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Brand, Logo &amp; Contact
                </a>
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'corridors']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'corridors' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Plot Corridors ({{ $corridors->count() }})
                </a>
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'options']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'options' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Form Dropdowns ({{ $formOptions->count() }})
                </a>
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'content']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'content' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Pages, Copy &amp; Photos ({{ $contents->count() }})
                </a>
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'media']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'media' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Gallery, Projects & FAQs ({{ $mediaItems->total() }})
                </a>
                <a href="{{ route('admin.landing-cms.index', ['tab' => 'inquiries']) }}" class="rounded-xl px-3 py-2 text-xs font-semibold transition {{ $activeTab === 'inquiries' ? 'bg-rose-100 text-rose-950 border border-rose-200' : 'text-slate-600 hover:bg-slate-100' }}">
                    Callback Inquiries ({{ $inquiries->total() }})
                </a>
            </nav>

            <div>
                @if ($activeTab === 'corridors')
                    <button type="button" command="show-modal" commandfor="create-corridor-modal" class="btn-primary btn-sm">+ Add Corridor</button>
                @elseif ($activeTab === 'options')
                    <button type="button" command="show-modal" commandfor="create-option-modal" class="btn-primary btn-sm">+ Add Dropdown Option</button>
                @elseif ($activeTab === 'media')
                    <button type="button" command="show-modal" commandfor="create-media-modal" class="btn-primary btn-sm">+ Add Media / Review / FAQ</button>
                @endif
            </div>
        </div>

        {{-- TAB 0: WEBSITE BRAND, LOGO, FAVICON & CONTACT --}}
        @if ($activeTab === 'branding')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 class="text-base font-bold text-slate-900">Website Brand Name, Logo, Favicon &amp; Contact Details</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Changes update the public website header/footer, browser favicon tab icon, login pages, and dashboard sidebars automatically.</p>
                </div>

                <form method="POST" action="{{ route('admin.landing-cms.branding.update') }}" enctype="multipart/form-data" class="grid gap-5 sm:grid-cols-2">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="brand-name" class="block text-xs font-semibold text-slate-700 mb-1">Brand / Company Name *</label>
                        <input id="brand-name" name="company_name" type="text" required value="{{ old('company_name', $companySettings?->company_name ?? config('app.name')) }}" class="form-control">
                    </div>

                    <div>
                        <label for="brand-tagline" class="block text-xs font-semibold text-slate-700 mb-1">Brand Tagline</label>
                        <input id="brand-tagline" name="brand_tagline" type="text" value="{{ old('brand_tagline', $companySettings?->brand_tagline) }}" placeholder="Plots & Associate Partners" class="form-control">
                    </div>

                    <div>
                        <label for="brand-phone" class="block text-xs font-semibold text-slate-700 mb-1">Contact Mobile Number</label>
                        <input id="brand-phone" name="support_phone" type="text" value="{{ old('support_phone', $companySettings?->support_phone) }}" placeholder="+91 98765 43210" class="form-control">
                    </div>

                    <div>
                        <label for="brand-email" class="block text-xs font-semibold text-slate-700 mb-1">Support / Advisory Email</label>
                        <input id="brand-email" name="support_email" type="email" value="{{ old('support_email', $companySettings?->support_email) }}" placeholder="info@yourcompany.com" class="form-control">
                    </div>

                    <div>
                        <label for="brand-hours" class="block text-xs font-semibold text-slate-700 mb-1">Advisory Hours</label>
                        <input id="brand-hours" name="advisory_hours" type="text" value="{{ old('advisory_hours', $companySettings?->advisory_hours ?? 'Mon–Sat, 10:00 AM – 6:30 PM IST') }}" class="form-control">
                    </div>

                    <div>
                        <label for="brand-address" class="block text-xs font-semibold text-slate-700 mb-1">Office Address</label>
                        <input id="brand-address" name="office_address" type="text" value="{{ old('office_address', $companySettings?->office_address) }}" placeholder="Main Road, City, State" class="form-control">
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <label for="brand-logo" class="block text-xs font-bold text-slate-800">Website Logo (PNG / JPG / WEBP / SVG)</label>
                                <span class="text-[11px] text-slate-500">Shown in top navigation, footer &amp; sidebars.</span>
                            </div>
                            @if (! empty($siteBrand['logo_url']))
                                <img src="{{ $siteBrand['logo_url'] }}" alt="Current Logo" class="h-10 w-auto max-w-[120px] rounded border border-slate-200 bg-white p-1 object-contain">
                            @endif
                        </div>
                        <input id="brand-logo" name="logo_file" type="file" accept=".png,.jpg,.jpeg,.webp,.svg" class="form-control bg-white text-xs">
                        @if (! empty($companySettings?->logo_path))
                            <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-medium">
                                <input type="checkbox" name="remove_logo" value="1" class="accent-rose-600">
                                <span>Remove current uploaded logo (use monogram badge)</span>
                            </label>
                        @endif
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <label for="brand-favicon" class="block text-xs font-bold text-slate-800">Browser Favicon (ICO / PNG / SVG)</label>
                                <span class="text-[11px] text-slate-500">Small icon shown in browser tabs (square recommended).</span>
                            </div>
                            @if (! empty($siteBrand['favicon_url']))
                                <img src="{{ $siteBrand['favicon_url'] }}" alt="Current Favicon" class="h-9 w-9 rounded border border-slate-200 bg-white p-1 object-contain">
                            @endif
                        </div>
                        <input id="brand-favicon" name="favicon_file" type="file" accept=".ico,.png,.jpg,.jpeg,.svg" class="form-control bg-white text-xs">
                        @if (! empty($companySettings?->favicon_path))
                            <label class="inline-flex items-center gap-2 text-xs text-rose-700 font-medium">
                                <input type="checkbox" name="remove_favicon" value="1" class="accent-rose-600">
                                <span>Remove current uploaded favicon</span>
                            </label>
                        @endif
                    </div>

                    <div class="sm:col-span-2 pt-2">
                        <button type="submit" class="btn-primary">
                            Save Website Brand, Logo &amp; Contact Settings
                        </button>
                    </div>
                </form>
            </section>
        @endif

        {{-- TAB 1: PLOT CORRIDORS --}}
        @if ($activeTab === 'corridors')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Plot Areas / Corridors (Dynamic Form Dropdown)</h2>
                    <p class="text-xs text-slate-600">Active corridors appear on the public Landing Page cards AND inside the Plot Finder & Callback dropdowns.</p>
                </div>

                <x-ui.table id="cms-corridors-table" caption="Configured Plot Corridors">
                    <thead>
                        <tr>
                            <th scope="col">Corridor</th>
                            <th scope="col">Tag</th>
                            <th scope="col">Size Range</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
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
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" command="show-modal" commandfor="edit-corridor-{{ $corridor->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.landing-cms.corridors.toggle', $corridor) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="corridors">
                                            <button type="submit" class="btn-secondary btn-sm">
                                                {{ $corridor->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 2: FORM DROPDOWN OPTIONS --}}
        @if ($activeTab === 'options')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Inquiry &amp; Plot Finder Dropdown Options</h2>
                    <p class="text-xs text-slate-600">Manage Plot Dimension, Advisory Intent, and Inquiry Type options displayed on the public website forms.</p>
                </div>

                <x-ui.table id="cms-options-table" caption="Active & Inactive Form Dropdown Options">
                    <thead>
                        <tr>
                            <th scope="col">Group</th>
                            <th scope="col">Label</th>
                            <th scope="col">Value</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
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
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" command="show-modal" commandfor="edit-option-{{ $opt->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.landing-cms.options.toggle', $opt) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="options">
                                            <button type="submit" class="btn-secondary btn-sm">
                                                {{ $opt->is_active ? 'Disable' : 'Enable' }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>
            </section>
        @endif

        {{-- TAB 3: PAGES, SECTION COPY & PHOTOS --}}
        @if ($activeTab === 'content')
            @php
                $sectionMetaLabels = [
                    'hero' => ['Home Hero Banner & Photo', 'Top banner of Home page (with Hero photograph)'],
                    'home_welcome' => ['Home Welcome Section & Photo', 'Welcome To section on Home page'],
                    'launch_spotlight' => ['Featured Launch Card & Photo', 'Orange showcase card on Home page'],
                    'advisory' => ['Home Supporting Paragraph', 'Shown inside Welcome & Advisory copy'],
                    'about_page' => ['About Us Page (/about)', 'Page heading, story, Mission, Promise & About photo'],
                    'projects_page' => ['Plots & Projects Page (/projects)', 'Top header title & subtitle on Plots page'],
                    'gallery_page' => ['Gallery Page (/gallery)', 'Top header title & subtitle on Photo Gallery page'],
                    'faq_page' => ['FAQ & Buyer Guide Page (/faqs)', 'Top header title & subtitle on FAQ page'],
                    'contact_page' => ['Contact Page (/contact)', 'Top header title & subtitle on Contact page'],
                    'footer' => ['Website Footer Overview', 'Short company overview shown in dark green footer'],
                ];
                $imageSectionKeys = ['hero', 'home_welcome', 'launch_spotlight', 'about_page'];
            @endphp
            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm space-y-5">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Edit Website Pages, Headings, Copy &amp; Section Photos</h2>
                    <p class="text-xs text-slate-600 mt-0.5">Change text or upload new photos for Home, About Us, Projects, Gallery, FAQ, Contact, and Footer directly from here.</p>
                </div>

                <div class="grid gap-5 lg:grid-cols-2">
                    @foreach ($contents as $content)
                        @php
                            [$secHeading, $secHelp] = $sectionMetaLabels[$content->section_key] ?? [ucfirst(str_replace('_', ' ', $content->section_key)), ''];
                            $currentImage = $content->meta['image'] ?? ($content->section_key === 'hero' ? ($content->meta['hero_image'] ?? 'images/hero-township.jpg') : null);
                            $isAbout = $content->section_key === 'about_page';
                        @endphp
                        <form method="POST" action="{{ route('admin.landing-cms.contents.update', $content) }}" enctype="multipart/form-data" class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5 space-y-3">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="redirect_tab" value="content">

                            <div class="border-b border-slate-200/80 pb-2">
                                <div class="text-xs font-bold uppercase tracking-wider text-emerald-900">{{ $secHeading }}</div>
                                @if ($secHelp !== '')
                                    <div class="text-[11px] text-slate-500">{{ $secHelp }}</div>
                                @endif
                            </div>

                            <div class="grid sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Eyebrow / Tag</label>
                                    <input name="eyebrow" type="text" value="{{ $content->eyebrow }}" class="form-control">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Main Title *</label>
                                    <input name="title" type="text" value="{{ $content->title }}" required class="form-control">
                                </div>
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Subtitle (Shown below banner title)</label>
                                <input name="subtitle" type="text" value="{{ $content->subtitle }}" class="form-control">
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1">Body Copy / Story</label>
                                <textarea name="body" rows="3" class="form-control">{{ $content->body }}</textarea>
                            </div>

                            @if ($content->section_key === 'launch_spotlight')
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1">Highlight Bullets (one per line)</label>
                                    <textarea name="highlights_text" rows="3" class="form-control text-xs">{{ implode("\n", $content->meta['highlights'] ?? []) }}</textarea>
                                </div>
                            @endif

                            @if ($isAbout)
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Our Mission Text</label>
                                        <textarea name="mission_text" rows="2" class="form-control text-xs">{{ $content->meta['mission'] ?? '' }}</textarea>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Our Promise Text</label>
                                        <textarea name="promise_text" rows="2" class="form-control text-xs">{{ $content->meta['promise'] ?? '' }}</textarea>
                                    </div>
                                </div>
                            @elseif (! in_array($content->section_key, ['projects_page', 'gallery_page', 'faq_page', 'contact_page', 'footer'], true))
                                <div class="grid sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Button Label</label>
                                        <input name="cta_label" type="text" value="{{ $content->cta_label }}" class="form-control">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">Button URL</label>
                                        <input name="cta_url" type="text" value="{{ $content->cta_url }}" class="form-control">
                                    </div>
                                </div>
                            @endif

                            @if (in_array($content->section_key, $imageSectionKeys, true))
                                <div class="rounded-lg border border-slate-200 bg-white p-3 space-y-2">
                                    <div class="flex items-center justify-between gap-3">
                                        <span class="text-xs font-semibold text-slate-700">Section Photo (PNG / JPG / WEBP)</span>
                                        @if ($currentImage)
                                            <img src="{{ asset($currentImage) }}" alt="{{ $secHeading }}" class="h-12 w-20 rounded object-cover border border-slate-200">
                                        @endif
                                    </div>
                                    <input name="image_file" type="file" accept="image/*" class="form-control text-xs">
                                </div>
                            @endif

                            <button type="submit" class="btn-primary btn-sm">
                                Save {{ $secHeading }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- TAB 4: GALLERY, FEATURED PROJECTS, TESTIMONIALS & FAQs --}}
        @if ($activeTab === 'media')
            <section class="rounded-2xl border border-slate-200 bg-white p-4 sm:p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Gallery Photos, Featured Projects, Reviews &amp; FAQs</h2>
                        <p class="text-xs text-slate-500">Upload gallery photos, edit titles, hide or delete items anytime.</p>
                    </div>
                    <search>
                        <form method="GET" action="{{ route('admin.landing-cms.index') }}" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="tab" value="media">
                            <select name="media_type" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                                <option value="">All Media Types</option>
                                @foreach (['featured_project' => 'Featured Projects', 'gallery' => 'Photo Gallery', 'testimonial' => 'Testimonials', 'faq' => 'FAQs'] as $val => $lbl)
                                    <option value="{{ $val }}" @selected($mediaTypeFilter === $val)>{{ $lbl }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-primary btn-sm">Filter</button>
                            @if ($mediaTypeFilter !== '')
                                <a href="{{ route('admin.landing-cms.index', ['tab' => 'media']) }}" class="btn-secondary btn-sm">Reset</a>
                            @endif
                        </form>
                    </search>
                </div>

                <x-ui.table id="cms-media-table" :caption="'Dynamic Landing Items (' . $mediaItems->total() . ' total)'">
                    <thead>
                        <tr>
                            <th scope="col">Type</th>
                            <th scope="col">Preview</th>
                            <th scope="col">Title</th>
                            <th scope="col">Subtitle</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($mediaItems as $item)
                            <tr>
                                <th scope="row">{{ $item->type }}</th>
                                <td data-label="Preview">
                                    @if ($item->image_path)
                                        <img src="{{ asset($item->image_path) }}" alt="{{ $item->title }}" class="h-10 w-16 rounded object-cover border border-slate-200">
                                    @else
                                        <span class="text-xs text-slate-400">Text Only</span>
                                    @endif
                                </td>
                                <td data-label="Title">{{ $item->title }}</td>
                                <td data-label="Subtitle">{{ $item->subtitle ?? '—' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $item->is_active ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $item->is_active ? 'Visible' : 'Hidden' }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" command="show-modal" commandfor="edit-media-{{ $item->id }}" class="btn-secondary btn-sm">
                                            Edit
                                        </button>
                                        <form method="POST" action="{{ route('admin.landing-cms.media.toggle', $item) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="media">
                                            <button type="submit" class="btn-secondary btn-sm">
                                                {{ $item->is_active ? 'Hide' : 'Show' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.landing-cms.media.destroy', $item) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-semibold text-rose-800 hover:bg-rose-100 transition cursor-pointer">
                                                Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-ui.table>

                @if ($mediaItems->hasPages())
                    <div class="pt-2">
                        {{ $mediaItems->appends(['tab' => 'media'])->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- TAB 5: CALLBACK INQUIRIES --}}
        @if ($activeTab === 'inquiries')
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-bold text-slate-900">Public Callback &amp; Site-Visit Inquiries ({{ $inquiries->total() }})</h2>
                        <p class="text-xs text-slate-600">Submitted from the public Landing Page callback form.</p>
                    </div>
                    <search>
                        <form method="GET" action="{{ route('admin.landing-cms.index') }}" class="flex flex-wrap items-center gap-2">
                            <input type="hidden" name="tab" value="inquiries">
                            <input type="search" name="inquiry_search" value="{{ $inquirySearch }}" placeholder="Name, mobile, corridor..." class="rounded-xl border border-slate-300 px-3 py-2 text-xs">
                            <select name="inquiry_status" class="rounded-xl border border-slate-300 px-3 py-2 text-xs bg-white">
                                <option value="">All Statuses</option>
                                @foreach (['NEW', 'CONTACTED', 'ARCHIVED'] as $ist)
                                    <option value="{{ $ist }}" @selected($inquiryStatusFilter === $ist)>{{ $ist }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="btn-primary btn-sm">Filter</button>
                        </form>
                    </search>
                </div>

                <x-ui.table id="cms-inquiries-table" caption="Recent Landing Page Inquiries">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Mobile</th>
                            <th scope="col">Corridor</th>
                            <th scope="col">Type / Size</th>
                            <th scope="col">Status</th>
                            <th scope="col">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($inquiries as $inq)
                            <tr>
                                <th scope="row">{{ $inq->full_name }}</th>
                                <td data-label="Mobile" class="font-mono text-xs">{{ $inq->normalized_mobile }}</td>
                                <td data-label="Corridor">{{ $inq->preferred_area }}</td>
                                <td data-label="Type / Size">{{ $inq->inquiry_type }} {{ $inq->plot_dimension ? '(' . $inq->plot_dimension . ')' : '' }}</td>
                                <td data-label="Status">
                                    <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $inq->status === 'NEW' ? 'bg-amber-50 text-amber-800' : 'bg-emerald-50 text-emerald-800' }}">
                                        {{ $inq->status }}
                                    </span>
                                </td>
                                <td data-label="Actions">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('admin.landing-cms.inquiries.update', $inq) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="redirect_tab" value="inquiries">
                                            <select name="status" class="rounded-lg border border-slate-300 px-2 py-1 text-xs bg-white">
                                                <option value="NEW" @selected($inq->status === 'NEW')>NEW</option>
                                                <option value="CONTACTED" @selected($inq->status === 'CONTACTED')>CONTACTED</option>
                                                <option value="ARCHIVED" @selected($inq->status === 'ARCHIVED')>ARCHIVED</option>
                                            </select>
                                            <button type="submit" class="btn-secondary btn-sm">Save</button>
                                        </form>
                                        @if (auth()->user()->hasRole(\App\Enums\UserRole::SuperAdmin, \App\Enums\UserRole::SalesAdmin))
                                            <form method="POST" action="{{ route('admin.inquiries.convert', $inq) }}">
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">Convert to Lead →</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-slate-500 py-8">No inquiries matched your filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($inquiries->hasPages())
                    <div class="pt-2">
                        {{ $inquiries->appends(['tab' => 'inquiries'])->links() }}
                    </div>
                @endif
            </section>
        @endif

        {{-- Create Modals --}}
        <x-ui.modal id="create-corridor-modal" title="Add Plot Area / Corridor">
            <form method="POST" action="{{ route('admin.landing-cms.corridors.store') }}" class="space-y-4" data-validate>
                @csrf
                <input type="hidden" name="redirect_tab" value="corridors">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="c-name" class="block text-xs font-semibold text-slate-700 mb-1">Corridor Name *</label>
                        <input id="c-name" name="name" type="text" required placeholder="e.g. West Tech Park" class="form-control">
                    </div>
                    <div>
                        <label for="c-tag" class="block text-xs font-semibold text-slate-700 mb-1">Badge Tag *</label>
                        <input id="c-tag" name="tag" type="text" required placeholder="e.g. High Growth" class="form-control">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="c-size" class="block text-xs font-semibold text-slate-700 mb-1">Size Range *</label>
                        <input id="c-size" name="size_range_label" type="text" required placeholder="1,000 – 2,000 sq.ft" class="form-control">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="c-desc" class="block text-xs font-semibold text-slate-700 mb-1">Short Description *</label>
                        <textarea id="c-desc" name="description" rows="2" required placeholder="40ft paved avenues & clear titles" class="form-control"></textarea>
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">+ Add Corridor</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="create-option-modal" title="Add Landing Form Dropdown Option">
            <form method="POST" action="{{ route('admin.landing-cms.options.store') }}" class="space-y-4" data-validate>
                @csrf
                <input type="hidden" name="redirect_tab" value="options">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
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
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">+ Add Option</button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="create-media-modal" title="Add Gallery, Featured Project, Testimonial or FAQ">
            <form method="POST" action="{{ route('admin.landing-cms.media.store') }}" enctype="multipart/form-data" class="space-y-4" data-validate>
                @csrf
                <input type="hidden" name="redirect_tab" value="media">
                <div class="grid gap-4 sm:grid-cols-2">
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
                    <div>
                        <label for="m-rating" class="block text-xs font-semibold text-slate-700 mb-1">Rating (1–5 for Reviews)</label>
                        <input id="m-rating" name="rating" type="number" min="1" max="5" class="form-control">
                    </div>
                    <div class="sm:col-span-2">
                        <label for="m-body" class="block text-xs font-semibold text-slate-700 mb-1">Description / Quote / Answer</label>
                        <textarea id="m-body" name="body" rows="2" class="form-control"></textarea>
                    </div>
                    <div class="sm:col-span-2">
                        <label for="m-file" class="block text-xs font-semibold text-slate-700 mb-1">Upload Image (Optional)</label>
                        <input id="m-file" name="image_file" type="file" accept="image/*" class="form-control">
                    </div>
                </div>
                <div class="flex justify-end pt-2">
                    <button type="submit" class="btn-primary">+ Add Landing Item</button>
                </div>
            </form>
        </x-ui.modal>

        {{-- Edit Modals --}}
        @foreach ($corridors as $corridor)
            <x-ui.modal id="edit-corridor-{{ $corridor->id }}" :title="'Edit Corridor — ' . $corridor->name">
                <form method="POST" action="{{ route('admin.landing-cms.corridors.update', $corridor) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_tab" value="corridors">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Corridor Name *</label>
                            <input type="text" name="name" value="{{ $corridor->name }}" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Badge Tag *</label>
                            <input type="text" name="tag" value="{{ $corridor->tag }}" required class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Size Range *</label>
                            <input type="text" name="size_range_label" value="{{ $corridor->size_range_label }}" required class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Description *</label>
                            <textarea name="description" rows="2" required class="form-control">{{ $corridor->description }}</textarea>
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Update Corridor</button>
                    </div>
                </form>
            </x-ui.modal>
        @endforeach

        @foreach ($formOptions as $opt)
            <x-ui.modal id="edit-option-{{ $opt->id }}" :title="'Edit Option — ' . $opt->group_key">
                <form method="POST" action="{{ route('admin.landing-cms.options.update', $opt) }}" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_tab" value="options">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Display Label *</label>
                            <input type="text" name="label" value="{{ $opt->label }}" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Sort Order</label>
                            <input type="number" name="sort_order" min="0" value="{{ $opt->sort_order }}" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Update Option</button>
                    </div>
                </form>
            </x-ui.modal>
        @endforeach

        @foreach ($mediaItems as $item)
            <x-ui.modal id="edit-media-{{ $item->id }}" :title="'Edit ' . ucfirst(str_replace('_', ' ', $item->type))">
                <form method="POST" action="{{ route('admin.landing-cms.media.update', $item) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="redirect_tab" value="media">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Title / Name / Question *</label>
                            <input type="text" name="title" value="{{ $item->title }}" required class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Subtitle / Location / Role</label>
                            <input type="text" name="subtitle" value="{{ $item->subtitle }}" class="form-control">
                        </div>
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Body / Quote / Answer</label>
                            <textarea name="body" rows="3" class="form-control">{{ $item->body }}</textarea>
                        </div>
                        @if ($item->image_path)
                            <div class="sm:col-span-2 flex items-center gap-3 rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                                <img src="{{ asset($item->image_path) }}" alt="{{ $item->title }}" class="h-14 w-24 rounded object-cover border border-slate-200">
                                <span class="text-xs text-slate-600">Current uploaded image</span>
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Replace Image (Optional)</label>
                            <input type="file" name="image_file" accept="image/*" class="form-control">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">Rating (1–5)</label>
                            <input type="number" name="rating" min="1" max="5" value="{{ $item->rating }}" class="form-control">
                        </div>
                    </div>
                    <div class="flex justify-end pt-2">
                        <button type="submit" class="btn-primary">Update Item</button>
                    </div>
                </form>
            </x-ui.modal>
        @endforeach
    </div>
@endsection
