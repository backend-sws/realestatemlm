@extends('layouts.admin')

@section('title', $customer->name . ' — Customer Profile')
@section('page-title', 'Customer Profile: ' . $customer->name)

@section('content')
    <div class="space-y-6 w-full">
        @include('admin.customers._nav')

        {{-- Financial Summary Strip --}}
        <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#034F2F]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Booked Plots</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#001935]">{{ $bookings->count() }}</div>
            </div>
            <div class="rounded-2xl border border-sky-200 bg-white p-4 shadow-2xs border-t-4 border-t-sky-600">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Agreed</div>
                <div class="mt-1 text-2xl font-display font-bold text-sky-950">₹{{ number_format($summary['net_total']) }}</div>
            </div>
            <div class="rounded-2xl border border-teal-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#009966]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Total Paid</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#034F2F]">₹{{ number_format($summary['paid_total']) }}</div>
            </div>
            <div class="rounded-2xl border border-orange-200 bg-white p-4 shadow-2xs border-t-4 border-t-[#EC7308]">
                <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Balance Due</div>
                <div class="mt-1 text-2xl font-display font-bold text-[#c25500]">₹{{ number_format($summary['balance_due']) }}</div>
            </div>
        </section>

        <div class="grid gap-6 lg:grid-cols-12">
            {{-- Compact Customer Profile Card (Small Avatar) --}}
            <section class="lg:col-span-5 rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                <div class="admin-card-header px-5 py-3.5 flex items-center gap-3">
                    @if ($customer->profile_photo_path)
                        <img src="{{ route('profile.photo', $customer) }}" alt="{{ $customer->name }}" style="width: 44px; height: 44px;" class="rounded-full object-cover border border-emerald-200 bg-white shrink-0">
                    @else
                        <span style="width: 44px; height: 44px;" class="inline-flex items-center justify-center rounded-full bg-[#034F2F] text-white font-display font-bold text-sm shrink-0">
                            {{ strtoupper(substr($customer->name, 0, 1)) }}
                        </span>
                    @endif
                    <div class="min-w-0">
                        <h2 class="font-display text-sm font-bold truncate">{{ $customer->name }}</h2>
                        <p class="text-xs truncate">{{ $customer->email }} &middot; {{ $customer->mobile }}</p>
                    </div>
                </div>

                <div class="p-5 space-y-3 text-xs">
                    @php $completionPct = $customer->profileCompletionPercent(); @endphp
                    <div class="rounded-xl border border-emerald-100 bg-[#f6fbf8] p-3 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-[#034F2F]">Profile Completion: {{ $completionPct }}%</span>
                            <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $customer->is_profile_locked ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-800' }}">
                                {{ $customer->is_profile_locked ? 'LOCKED' : 'EDITABLE' }}
                            </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-200 overflow-hidden">
                            <div class="h-full rounded-full {{ $completionPct >= 80 ? 'bg-[#009966]' : 'bg-[#EC7308]' }}" style="width: {{ $completionPct }}%"></div>
                        </div>
                        @if (auth()->user()->canAccess('module.customers.approve'))
                            <form method="POST" action="{{ route('admin.customers.toggle-profile-lock', $customer) }}" class="pt-1">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="{{ $customer->is_profile_locked ? 'btn-secondary' : 'btn-saffron' }} btn-sm w-full">
                                    {{ $customer->is_profile_locked ? 'Unlock Profile for Editing' : 'Lock Profile (Prevent Customer Edits)' }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <dl class="space-y-2">
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Sponsor / Associate</dt><dd class="font-semibold text-[#034F2F]">{{ $customer->referredByAssociate ? $customer->referredByAssociate->associate_code . ' (' . $customer->referredByAssociate->user?->name . ')' : 'Direct' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Father / Husband</dt><dd class="font-medium">{{ $customer->father_husband_name ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Gender / DOB</dt><dd class="font-medium">{{ $customer->gender ?: '—' }} {{ $customer->date_of_birth ? '• ' . $customer->date_of_birth->format('d M Y') : '' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">PAN No.</dt><dd class="font-mono font-semibold">{{ $customer->pan_number ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Address</dt><dd class="font-medium text-right">{{ $customer->address ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Landmark</dt><dd class="font-medium">{{ $customer->landmark ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">City / State / Pin</dt><dd class="font-medium text-right">{{ trim(($customer->city ?? '') . ($customer->state ? ', ' . $customer->state : '') . ($customer->pincode ? ' - ' . $customer->pincode : ''), ', -') ?: '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Country</dt><dd class="font-medium">{{ $customer->country ?: 'India' }}</dd></div>
                        <div class="flex justify-between gap-2 pt-2 border-t border-slate-100"><dt class="text-slate-500">Nominee</dt><dd class="font-semibold text-[#001935]">{{ $customer->nominee_name ? $customer->nominee_name . ($customer->nominee_relation ? ' (' . $customer->nominee_relation . ')' : '') : '—' }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Account Status</dt><dd class="font-bold text-[#034F2F]">{{ $customer->status }}</dd></div>
                        <div class="flex justify-between gap-2"><dt class="text-slate-500">Last Login</dt><dd class="font-medium">{{ $customer->last_login_at?->format('d M Y H:i') ?? 'Never' }}</dd></div>
                    </dl>
                </div>
            </section>

            {{-- Plot Bookings, Payment Ledger & Support Tickets --}}
            <div class="lg:col-span-7 space-y-6">
                <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header-soft px-5 py-3.5 flex items-center justify-between gap-3">
                        <h3 class="font-display text-sm font-bold text-[#034F2F]">Plot Bookings ({{ $bookings->count() }})</h3>
                        <a href="{{ route('admin.bookings.new') }}" class="btn-saffron btn-sm">+ New Booking</a>
                    </div>
                    <div class="p-4">
                        <x-ui.table id="customer-bookings-table" caption="Customer Plot Bookings">
                            <thead>
                                <tr>
                                    <th scope="col">Booking No</th>
                                    <th scope="col">Project / Plot</th>
                                    <th scope="col">Paid / Net</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Ledger</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($bookings as $bk)
                                    <tr>
                                        <th scope="row">{{ $bk->booking_number }}</th>
                                        <td data-label="Plot">{{ $bk->plot?->project?->name }} / <strong>{{ $bk->plot?->plot_number }}</strong></td>
                                        <td data-label="Paid / Net">₹{{ number_format($bk->totalPaidAmount()) }} / ₹{{ number_format($bk->netPayablePrice()) }}</td>
                                        <td data-label="Status">{{ $bk->status->label() }}</td>
                                        <td data-label="Ledger">
                                            <a href="{{ route('admin.bookings.ledger', ['booking_id' => $bk->booking_number]) }}" class="text-xs font-semibold text-[#EC7308] hover:underline">Ledger →</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-slate-500 py-5">No plot bookings yet for this customer.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header-soft px-5 py-3.5">
                        <h3 class="font-display text-sm font-bold text-[#034F2F]">Complete Payment Ledger ({{ $payments->count() }})</h3>
                    </div>
                    <div class="p-4">
                        <x-ui.table id="customer-payment-ledger-table" caption="Installment & Payment History">
                            <thead>
                                <tr>
                                    <th scope="col">Booking / Plot</th>
                                    <th scope="col">Inst #</th>
                                    <th scope="col">Date</th>
                                    <th scope="col">Mode / Ref</th>
                                    <th scope="col">Paid (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($payments as $pmt)
                                    <tr>
                                        <th scope="row">
                                            <div class="text-xs font-bold text-[#034F2F]">{{ $pmt->booking_number_label }}</div>
                                            <div class="text-[11px] text-slate-500">{{ $pmt->plot_label }}</div>
                                        </th>
                                        <td data-label="Inst #">#{{ $pmt->installment_no }}</td>
                                        <td data-label="Date">{{ $pmt->paid_at?->format('d M Y') ?? $pmt->created_at?->format('d M Y') }}</td>
                                        <td data-label="Mode / Ref">
                                            <div class="text-xs font-medium">{{ $pmt->payment_mode }}</div>
                                            <div class="text-[11px] font-mono text-slate-500">{{ $pmt->bank_reference ?: $pmt->receipt_number }}</div>
                                        </td>
                                        <td data-label="Paid" class="font-bold text-[#034F2F]">₹{{ number_format((float) $pmt->paid_amount, 2) }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-slate-500 py-5">No payments recorded yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </section>

                <section class="rounded-2xl border border-emerald-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header-soft px-5 py-3.5">
                        <h3 class="font-display text-sm font-bold text-[#034F2F]">Helpdesk Tickets ({{ $tickets->count() }})</h3>
                    </div>
                    <div class="p-4">
                        <x-ui.table id="customer-tickets-table" caption="Customer Support Tickets">
                            <thead>
                                <tr>
                                    <th scope="col">Subject</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($tickets as $ticket)
                                    <tr>
                                        <th scope="row">{{ $ticket->subject }}</th>
                                        <td data-label="Category">{{ $ticket->category }}</td>
                                        <td data-label="Status">{{ $ticket->status }}</td>
                                        <td data-label="Date">{{ $ticket->created_at?->format('d M Y') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-slate-500 py-5">No support tickets raised by this customer.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </section>

                {{-- Customer Plot Enquiry Requests --}}
                <section class="rounded-2xl border border-slate-200 bg-white shadow-sm overflow-hidden">
                    <div class="admin-card-header px-5 py-3.5 flex items-center justify-between gap-2">
                        <h3 class="font-display text-sm font-bold text-slate-900">Plot Enquiry Requests ({{ $plotInquiries->count() }})</h3>
                        <a href="{{ route('admin.landing-cms.index', ['tab' => 'inquiries']) }}" class="text-xs font-semibold text-[#034F2F] hover:underline">Manage in Inquiries →</a>
                    </div>
                    <div class="p-4">
                        <x-ui.table id="admin-customer-plot-inquiries-table" caption="Customer Plot Enquiry Requests">
                            <thead>
                                <tr>
                                    <th scope="col">Date</th>
                                    <th scope="col">Project / Location</th>
                                    <th scope="col">Plot</th>
                                    <th scope="col">Notes</th>
                                    <th scope="col">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($plotInquiries as $inq)
                                    <tr>
                                        <td class="whitespace-nowrap text-xs text-slate-600">{{ $inq->created_at?->format('d M Y, h:i A') }}</td>
                                        <th scope="row">{{ $inq->preferred_area }}</th>
                                        <td data-label="Plot" class="font-semibold">{{ $inq->plot_dimension }}</td>
                                        <td data-label="Notes" class="text-xs text-slate-600">{{ $inq->notes }}</td>
                                        <td data-label="Status">
                                            <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-900">{{ $inq->status }}</span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-slate-500 py-5">No plot enquiry requests submitted by this customer.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </x-ui.table>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
