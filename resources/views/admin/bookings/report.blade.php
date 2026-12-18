@extends('layouts.admin')

@section('title', 'Flexi Booking Report — Booking')
@section('page-title', 'Booking — Flexi Booking Report')

@section('content')
    <div class="space-y-5 w-full">
        @include('admin.bookings._nav')

        @php
            $blocksByProject = $projects->mapWithKeys(fn ($p) => [
                $p->id => $p->blocks->map(fn ($b) => ['id' => $b->id, 'name' => $b->name])->values(),
            ]);
        @endphp

        {{-- Search Criteria --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header px-5 py-3.5">
                <h2 class="font-display text-sm font-bold tracking-wide uppercase">Search Criteria</h2>
            </div>

            <form method="GET" action="{{ route('admin.bookings.report') }}" class="p-5 space-y-4">
                <div class="grid gap-4 md:grid-cols-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">From Booking Date</label>
                        <input type="date" name="from_date" value="{{ $fromDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">To Booking Date</label>
                        <input type="date" name="to_date" value="{{ $toDate }}" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Booking Id :</label>
                        <input type="text" name="booking_id" value="{{ $bookingId }}" placeholder="BK-..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Customer Id :</label>
                        <input type="text" name="customer_id" value="{{ $customerId }}" placeholder="LD-..." class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">User Name :</label>
                        <input type="text" name="user_name" value="{{ $userName }}" placeholder="Customer name" class="form-control">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Associate Id :</label>
                        <input type="text" name="sponsor_id" value="{{ $sponsorId }}" placeholder="RE-1001..." class="form-control">
                    </div>
                    <div>
                        <label for="bk-report-project" class="block text-xs font-semibold text-slate-700 mb-1">Select Project :</label>
                        <select id="bk-report-project" name="project_id" class="form-control">
                            <option value="">Select Project</option>
                            @foreach ($projects as $project)
                                <option value="{{ $project->id }}" @selected($projectId === $project->id)>{{ $project->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="bk-report-block" class="block text-xs font-semibold text-slate-700 mb-1">Select Block :</label>
                        <select id="bk-report-block" name="project_block_id" class="form-control">
                            <option value="">Select Block</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Plot No :</label>
                        <input type="text" name="plot_no" value="{{ $plotNo }}" placeholder="Plot number" class="form-control">
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 pt-2 border-t border-slate-100">
                    <button type="submit" class="btn-primary">Search</button>
                    <a href="{{ route('admin.bookings.report') }}" class="btn-danger">Cancel</a>
                    <button type="submit" name="export" value="1" class="btn-saffron">Excel / CSV</button>
                </div>
            </form>
        </section>

        {{-- Flexi Booking Report Table --}}
        <section class="rounded-2xl border border-emerald-200 bg-white shadow-xs overflow-hidden">
            <div class="admin-card-header-soft px-5 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 class="font-display text-sm font-bold text-[#034F2F]">Flexi Booking Report ({{ $bookings->total() }})</h3>
                    <span class="rounded-full border border-amber-300 bg-amber-50 px-3 py-1 text-xs font-bold text-amber-900">
                        Pending Receipt Verification: ₹{{ number_format((float) ($pendingVerificationAmount ?? 0), 2) }} ({{ (int) ($pendingVerificationCount ?? 0) }})
                    </span>
                </div>
                <a href="{{ route('admin.bookings.new') }}" class="btn-primary btn-sm">+ New Booking</a>
            </div>
            <div class="p-4 space-y-4">
                <x-ui.table id="flexi-booking-report-table" caption="Flexi Booking Report">
                    <thead>
                        <tr>
                            <th scope="col">Booking Id</th>
                            <th scope="col">Date</th>
                            <th scope="col">Customer</th>
                            <th scope="col">Associate</th>
                            <th scope="col">Project / Plot</th>
                            <th scope="col">Total</th>
                            <th scope="col">Booking Amt</th>
                            <th scope="col">Paid</th>
                            <th scope="col">Balance</th>
                            <th scope="col">Status</th>
                            <th scope="col">Ledger</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($bookings as $booking)
                            @php
                                $paid = $booking->totalPaidAmount();
                                $pendingAmt = (float) $booking->payments->where('verification_status', 'PENDING')->sum('paid_amount');
                                $bal = max(0.0, $booking->netPayablePrice() - $paid);
                            @endphp
                            <tr>
                                <th scope="row">{{ $booking->booking_number }}</th>
                                <td data-label="Date">{{ $booking->created_at?->format('d M Y') }}</td>
                                <td data-label="Customer">
                                    <div class="font-semibold text-[#001935]">{{ $booking->lead?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $booking->lead?->mobile }}</div>
                                </td>
                                <td data-label="Associate">
                                    <div class="font-medium">{{ $booking->seller?->associate_code ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $booking->seller?->user?->name }}</div>
                                </td>
                                <td data-label="Project / Plot">
                                    <div class="font-semibold text-[#034F2F]">{{ $booking->plot?->project?->name ?? '—' }}</div>
                                    <div class="text-[11px] text-slate-600">Plot {{ $booking->plot?->plot_number }}</div>
                                </td>
                                <td data-label="Total">
                                    <div>₹{{ number_format($booking->netPayablePrice(), 2) }}</div>
                                    @if ((float) $booking->discount_amount > 0)
                                        <div class="text-[10px] text-emerald-700">Disc: -₹{{ number_format((float) $booking->discount_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td data-label="Booking Amt" class="font-medium text-slate-700">₹{{ number_format((float) ($booking->token_amount ?? 0), 2) }}</td>
                                <td data-label="Paid" class="font-semibold text-emerald-700">
                                    <div>₹{{ number_format($paid, 2) }}</div>
                                    @if ($pendingAmt > 0)
                                        <div class="text-[11px] font-semibold text-amber-700">Pending Verify: ₹{{ number_format($pendingAmt, 2) }}</div>
                                    @endif
                                </td>
                                <td data-label="Balance" class="font-semibold text-amber-700">
                                    ₹{{ number_format($bal, 2) }}
                                    @if ($booking->cancelled_at && (float) $booking->refund_amount > 0)
                                        <div class="text-[11px] font-semibold text-rose-700">Refunded: ₹{{ number_format((float) $booking->refund_amount, 2) }}</div>
                                    @endif
                                </td>
                                <td data-label="Status">
                                    <span class="rounded-full bg-[#eaf7f0] px-2.5 py-0.5 text-[11px] font-bold text-[#034F2F]">
                                        {{ $booking->status->label() }}
                                    </span>
                                </td>
                                <td data-label="Ledger">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($pendingAmt > 0 && auth()->user()?->hasRole(\App\Enums\UserRole::SuperAdmin))
                                            <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="rounded bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-900 hover:bg-amber-200">
                                                Verify / Reject
                                            </a>
                                        @endif
                                        <a href="{{ route('admin.bookings.ledger', ['booking_id' => $booking->booking_number]) }}" class="text-xs font-semibold text-[#EC7308] hover:underline">
                                            Ledger →
                                        </a>
                                        @if (auth()->user()->canAccess('sub.bookings.receipt') || auth()->user()->canAccess('sub.bookings.receipt.export'))
                                            @if ($booking->netPayablePrice() > 0 && $booking->totalPaidAmount() >= ($booking->netPayablePrice() - 0.01))
                                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking, 'final' => 1]) }}" class="text-xs font-bold text-[#034F2F] hover:underline">
                                                    Final Receipt
                                                </a>
                                            @else
                                                <a href="{{ route('admin.bookings.receipt', ['booking' => $booking]) }}" class="text-xs font-semibold text-[#034F2F] hover:underline">
                                                    Receipt
                                                </a>
                                            @endif
                                        @endif
                                        @if (! $booking->cancelled_at && auth()->user()->canAccess('module.bookings.edit'))
                                            <a href="{{ route('admin.bookings.edit', ['booking' => $booking]) }}" class="text-xs font-semibold text-sky-700 hover:underline">
                                                Edit
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="11" class="text-center text-slate-500 py-8">No bookings found for selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                @if ($bookings->hasPages())
                    <div class="pt-2">{{ $bookings->links() }}</div>
                @endif
            </div>
        </section>
    </div>

    <script>
        (function () {
            const blocksByProject = @json($blocksByProject);
            const projectSelect = document.getElementById('bk-report-project');
            const blockSelect = document.getElementById('bk-report-block');
            const selectedBlockId = "{{ $blockId }}";

            function populateBlocks() {
                const pid = projectSelect.value;
                const blocks = blocksByProject[pid] || [];
                blockSelect.innerHTML = '<option value="">Select Block</option>';
                blocks.forEach(function (b) {
                    const opt = document.createElement('option');
                    opt.value = b.id;
                    opt.textContent = b.name;
                    if (String(b.id) === String(selectedBlockId)) {
                        opt.selected = true;
                    }
                    blockSelect.appendChild(opt);
                });
            }

            projectSelect.addEventListener('change', populateBlocks);
            populateBlocks();
        })();
    </script>
@endsection
