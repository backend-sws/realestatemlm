<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PlotStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBookingRequest;
use App\Http\Requests\Admin\StorePaymentRequest;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\Lead;
use App\Models\Plot;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly PaymentService $paymentService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();
        $registryFilter = $request->string('registry_status')->toString();
        $eligibilityFilter = $request->string('eligibility')->toString();

        $bookings = Booking::query()
            ->with(['lead', 'plot.project', 'seller.user', 'payments', 'brokerageReceipts'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where('booking_number', 'like', $term)
                    ->orWhereHas('lead', fn ($q) => $q->where('name', 'like', $term)->orWhere('normalized_mobile', 'like', $term))
                    ->orWhereHas('plot', fn ($q) => $q->where('plot_number', 'like', $term));
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->when($registryFilter !== '', fn ($q) => $q->where('registry_status', $registryFilter))
            ->when($eligibilityFilter === 'eligible', fn ($q) => $q->whereNotNull('eligible_at')->whereNull('cancelled_at'))
            ->when($eligibilityFilter === 'pending', fn ($q) => $q->whereNull('eligible_at')->whereNull('cancelled_at'))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.bookings.index', [
            'bookings' => $bookings,
            'leads' => Lead::query()->whereNotIn('status', ['CLOSED', 'DUPLICATE_PENDING'])->orderByDesc('id')->get(),
            'availablePlots' => Plot::query()->with('project')->whereIn('status', [PlotStatus::Available->value, PlotStatus::Held->value])->get(),
            'associates' => Associate::query()->with('user')->where('status', 'ACTIVE')->get(),
            'plotStatuses' => PlotStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
            'registryFilter' => $registryFilter,
            'eligibilityFilter' => $eligibilityFilter,
        ]);
    }

    public function store(StoreBookingRequest $request): RedirectResponse
    {
        $result = $this->bookingService->createBooking($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.bookings.index');
    }

    public function update(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'agreed_price' => ['required', 'numeric', 'min:1'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->bookingService->updateBooking($request->user(), $booking, $validated);

        return $this->respondWithResult($request, $result, 'admin.bookings.index');
    }

    public function cancel(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        $result = $this->bookingService->cancelBooking(
            $request->user(),
            $booking,
            (float) ($validated['refund_amount'] ?? 0),
            $validated['reason'],
        );

        return $this->respondWithResult($request, $result, 'admin.bookings.index');
    }

    public function recordPayment(StorePaymentRequest $request, Booking $booking): RedirectResponse
    {
        $result = $this->paymentService->recordPayment(
            $request->user(),
            $booking,
            $request->validated(),
            $request->file('payment_slip'),
        );

        return $this->respondWithResult($request, $result, 'admin.bookings.index');
    }

    public function verifySale(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'registry_status' => ['required', 'string', 'in:PENDING,IN_PROGRESS,VERIFIED'],
            'verify_sale' => ['nullable', 'boolean'],
            'notes' => ['required', 'string', 'min:5', 'max:255'],
            'registry_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);

        $result = $this->bookingService->verifySaleAndRegistry(
            $request->user(),
            $booking,
            $validated['registry_status'],
            (bool) ($validated['verify_sale'] ?? false),
            $validated['notes'],
            $request->file('registry_document'),
        );

        return $this->respondWithResult($request, $result, 'admin.bookings.index');
    }
}
