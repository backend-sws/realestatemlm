<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PlotStatus;
use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AuditLog;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\PlcCharge;
use App\Models\Plot;
use App\Models\Project;
use App\Models\ProjectBlock;
use App\Models\SalePayment;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FlexiBookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
    ) {}

    public function create(): View
    {
        ProjectBlock::relinkOrphanPlots();

        $projects = Project::query()
            ->with([
                'blocks',
                'plots' => fn ($q) => $q
                    ->with('plcCharge')
                    ->where('status', PlotStatus::Available->value)
                    ->where('is_subdivided_parent', false)
                    ->orderBy('plot_number'),
            ])
            ->orderBy('name')
            ->get();

        $leads = Lead::query()
            ->whereNotIn('status', ['CLOSED', 'DUPLICATE_PENDING'])
            ->orderByDesc('id')
            ->get();

        $associates = Associate::query()
            ->with('user')
            ->where('status', 'ACTIVE')
            ->orderBy('associate_code')
            ->get();

        $plcs = PlcCharge::query()->where('is_active', true)->orderBy('name')->get();

        $companyBanks = CompanySettings::query()->latest('policy_version')->first()?->resolvedBankLabels() ?? [];

        return view('admin.bookings.new', [
            'projects' => $projects,
            'leads' => $leads,
            'associates' => $associates,
            'plcs' => $plcs,
            'plans' => ['Flexi Plan (30/70)', 'Full Payment Plan', '12-Month Installment Plan', '24-Month Installment Plan', 'Down Payment Plan'],
            'paymentModes' => ['BANK_TRANSFER', 'UPI', 'CHEQUE', 'CASH', 'RTGS_NEFT'],
            'banks' => $companyBanks,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_date' => ['required', 'date'],
            'customer_lead_id' => ['nullable', 'integer', 'exists:leads,id'],
            'customer_name' => ['required', 'string', 'max:150'],
            'mobile' => ['required', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'seller_associate_id' => ['required', 'integer', 'exists:associates,id'],
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'plot_id' => ['required', 'integer', 'exists:plots,id'],
            'plan_name' => ['required', 'string', 'max:120'],
            'rate_per_sqft' => ['required', 'numeric', 'min:0'],
            'plc_name' => ['nullable', 'string', 'max:120'],
            'plc_rate' => ['nullable', 'numeric', 'min:0'],
            'plc_charges' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:1'],
            'booking_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relationship' => ['nullable', 'string', 'max:80'],
            'payment_mode' => ['nullable', 'string', 'max:40'],
            'transaction_id' => ['nullable', 'string', 'max:120'],
            'bank_name' => ['nullable', 'string', 'max:120'],
        ]);

        $leadId = $validated['customer_lead_id'] ?? null;
        if ($leadId === null) {
            $normalizedMobile = preg_replace('/\D+/', '', $validated['mobile']) ?? $validated['mobile'];
            $lead = Lead::query()->create([
                'lead_code' => 'LD-'.strtoupper(Str::random(7)),
                'name' => trim($validated['customer_name']),
                'mobile' => trim($validated['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'email' => $validated['email'] ?? null,
                'normalized_email' => isset($validated['email']) ? strtolower(trim($validated['email'])) : null,
                'project_id' => $validated['project_id'],
                'associate_id' => $validated['seller_associate_id'],
                'source' => 'ADMIN_FLEXI_BOOKING',
                'status' => 'BOOKED',
            ]);
            $leadId = $lead->id;
        }

        $plot = Plot::query()->findOrFail($validated['plot_id']);
        $plotAmount = round((float) $plot->area * (float) $validated['rate_per_sqft'], 2);
        $plcCharges = (float) ($validated['plc_charges'] ?? 0);
        $otherCharges = (float) ($validated['other_charges'] ?? 0);
        $totalAmount = round($plotAmount + $plcCharges + $otherCharges, 2);
        if ($totalAmount <= 0) {
            $totalAmount = (float) $validated['total_amount'];
        }

        $paidAmount = (float) ($validated['paid_amount'] ?? 0);
        $tokenAmount = (float) ($validated['booking_amount'] ?? $paidAmount);

        $result = $this->bookingService->createBooking($request->user(), [
            'plot_id' => $plot->id,
            'customer_lead_id' => $leadId,
            'seller_associate_id' => $validated['seller_associate_id'],
            'agreed_price' => $totalAmount,
            'discount_amount' => 0,
            'token_amount' => $paidAmount > 0 ? $paidAmount : 0,
            'payment_terms' => $validated['plan_name'],
        ]);

        if (! $result->success) {
            return back()->withInput()->withErrors(['plot_id' => $result->message]);
        }

        /** @var Booking $booking */
        $booking = $result->data;
        $booking->update([
            'token_amount' => $tokenAmount,
            'payment_terms' => [
                'plan_name' => $validated['plan_name'],
                'booking_date' => $validated['booking_date'],
                'rate_per_sqft' => (float) $validated['rate_per_sqft'],
                'plot_amount' => $plotAmount,
                'plc_name' => $validated['plc_name'] ?? null,
                'plc_rate' => (float) ($validated['plc_rate'] ?? 0),
                'plc_charges' => $plcCharges,
                'other_charges' => $otherCharges,
                'total_amount' => $totalAmount,
                'booking_amount' => $tokenAmount,
                'nominee_name' => $validated['nominee_name'] ?? null,
                'nominee_relationship' => $validated['nominee_relationship'] ?? null,
                'payment_mode' => $validated['payment_mode'] ?? null,
                'transaction_id' => $validated['transaction_id'] ?? null,
                'bank_name' => $validated['bank_name'] ?? null,
            ],
        ]);

        if ($paidAmount > 0) {
            $firstPayment = $booking->payments()->orderBy('installment_no')->first();
            if ($firstPayment !== null) {
                $firstPayment->update([
                    'payment_mode' => $validated['payment_mode'] ?: 'BANK_TRANSFER',
                    'bank_reference' => $validated['transaction_id'] ?: $firstPayment->bank_reference,
                    'paid_at' => $validated['booking_date'],
                ]);
            }
        }

        return redirect()
            ->route('admin.bookings.ledger', ['booking_id' => $booking->booking_number])
            ->with('status', 'Booking '.$booking->booking_number.' created successfully.');
    }

    public function report(Request $request): View|StreamedResponse
    {
        $projects = Project::query()->with('blocks')->orderBy('name')->get();

        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();
        $bookingId = trim($request->string('booking_id')->toString());
        $customerId = trim($request->string('customer_id')->toString());
        $userName = trim($request->string('user_name')->toString());
        $sponsorId = trim($request->string('sponsor_id')->toString());
        $projectId = $request->integer('project_id');
        $blockId = $request->integer('project_block_id');
        $plotNo = trim($request->string('plot_no')->toString());

        ProjectBlock::relinkOrphanPlots($projectId > 0 ? $projectId : null);

        $query = Booking::query()
            ->with(['lead', 'plot.project', 'plot.block', 'seller.user', 'payments'])
            ->when($fromDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->when($bookingId !== '', fn ($q) => $q->where('booking_number', 'like', '%'.$bookingId.'%'))
            ->when($customerId !== '', fn ($q) => $q->whereHas('lead', function ($lq) use ($customerId): void {
                $lq->where('id', $customerId)
                    ->orWhere('name', 'like', '%'.$customerId.'%')
                    ->orWhere('mobile', 'like', '%'.$customerId.'%')
                    ->orWhere('email', 'like', '%'.$customerId.'%');
            }))
            ->when($userName !== '', fn ($q) => $q->whereHas('lead', fn ($lq) => $lq->where('name', 'like', '%'.$userName.'%')))
            ->when($sponsorId !== '', fn ($q) => $q->whereHas('seller', fn ($sq) => $sq->where('associate_code', 'like', '%'.$sponsorId.'%')))
            ->when($projectId > 0, fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('project_id', $projectId)))
            ->when($blockId > 0, fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('project_block_id', $blockId)))
            ->when($plotNo !== '', fn ($q) => $q->whereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', '%'.$plotNo.'%')))
            ->latest();

        if ($request->boolean('export')) {
            $rows = $query->get();

            return response()->streamDownload(function () use ($rows): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Booking No', 'Date', 'Customer', 'Mobile', 'Sponsor', 'Project', 'Block', 'Plot', 'Agreed Price', 'Paid', 'Balance', 'Status']);
                foreach ($rows as $row) {
                    $paid = $row->totalPaidAmount();
                    $balance = max(0.0, $row->netPayablePrice() - $paid);
                    fputcsv($out, [
                        $row->booking_number,
                        $row->created_at?->format('Y-m-d'),
                        $row->lead?->name ?? '',
                        $row->lead?->mobile ?? '',
                        $row->seller?->associate_code ?? '',
                        $row->plot?->project?->name ?? '',
                        $row->plot?->block?->name ?? $row->plot?->block_sector ?? '',
                        $row->plot?->plot_number ?? '',
                        (string) $row->agreed_price,
                        (string) $paid,
                        (string) $balance,
                        $row->status->label(),
                    ]);
                }
                fclose($out);
            }, 'flexi-booking-report-'.now()->format('Ymd-His').'.csv');
        }

        $bookings = $query->paginate(20)->withQueryString();

        return view('admin.bookings.report', [
            'projects' => $projects,
            'bookings' => $bookings,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'bookingId' => $bookingId,
            'customerId' => $customerId,
            'userName' => $userName,
            'sponsorId' => $sponsorId,
            'projectId' => $projectId,
            'blockId' => $blockId,
            'plotNo' => $plotNo,
        ]);
    }

    public function reverseForm(): View
    {
        $activeBookings = Booking::query()
            ->with(['lead', 'plot.project', 'payments'])
            ->latest()
            ->limit(100)
            ->get()
            ->filter(function (Booking $bk): bool {
                if ($bk->cancelled_at === null) {
                    return true;
                }

                return ($bk->totalPaidAmount() - (float) $bk->refund_amount) > 0.01;
            })
            ->values();

        return view('admin.bookings.reverse', [
            'activeBookings' => $activeBookings,
        ]);
    }

    public function reverseStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'booking_number' => ['required', 'string', 'max:60'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $booking = Booking::query()
            ->where('booking_number', trim($validated['booking_number']))
            ->first();

        if ($booking === null) {
            return back()->withInput()->withErrors(['booking_number' => 'Booking number not found.']);
        }

        $refundAmount = (float) ($validated['refund_amount'] ?? 0);
        $maxRefundable = max(0.0, round($booking->totalPaidAmount() - (float) ($booking->refund_amount ?? 0), 2));
        if ($refundAmount > $maxRefundable + 0.01) {
            return back()->withInput()->withErrors([
                'refund_amount' => 'Refund amount (₹'.number_format($refundAmount, 2).') cannot exceed customer paid / remaining refundable amount (₹'.number_format($maxRefundable, 2).').',
            ]);
        }

        $result = $this->bookingService->cancelBooking(
            $request->user(),
            $booking,
            $refundAmount,
            trim((string) ($validated['reason'] ?: 'Reversed via Flexi Booking Reverse')),
        );

        if (! $result->success) {
            return back()->withInput()->withErrors(['refund_amount' => $result->message]);
        }

        return redirect()
            ->route('admin.bookings.report')
            ->with('status', 'Booking '.$booking->booking_number.' reversed and plot released.');
    }

    public function ledger(Request $request): View
    {
        $bookingId = trim($request->string('booking_id')->toString());
        $booking = null;
        $refundLogs = collect();

        if ($bookingId !== '') {
            $booking = Booking::query()
                ->with([
                    'lead',
                    'plot.project',
                    'plot.block',
                    'seller.user',
                    'payments' => fn ($q) => $q->orderBy('installment_no'),
                    'commissionLedgers' => fn ($q) => $q->with('associate.user')->orderBy('id'),
                ])
                ->where('booking_number', $bookingId)
                ->first();

            if ($booking !== null) {
                $refundLogs = AuditLog::query()
                    ->with('actor:id,name')
                    ->where('entity_type', Booking::class)
                    ->where('entity_id', $booking->id)
                    ->whereIn('action', ['BOOKING_CANCELLED', 'BOOKING_ADDITIONAL_REFUND'])
                    ->latest()
                    ->get();
            }
        }

        $recentBookings = Booking::query()
            ->with(['lead', 'plot'])
            ->latest()
            ->limit(100)
            ->get();

        return view('admin.bookings.ledger', [
            'bookingId' => $bookingId,
            'booking' => $booking,
            'refundLogs' => $refundLogs,
            'recentBookings' => $recentBookings,
        ]);
    }

    public function receipt(Booking $booking, ?SalePayment $payment = null): View
    {
        if ($payment !== null && $payment->booking_id !== $booking->id) {
            abort(404);
        }

        $booking->load(['lead', 'plot.project', 'plot.block', 'seller.user', 'payments' => fn ($q) => $q->orderBy('installment_no')]);

        return view('admin.bookings.receipt', [
            'booking' => $booking,
            'payment' => $payment,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ]);
    }
}
