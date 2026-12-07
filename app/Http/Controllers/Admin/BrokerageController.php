<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreBrokerageReceiptRequest;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Services\BrokerageReceiptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BrokerageController extends Controller
{
    public function __construct(
        private readonly BrokerageReceiptService $brokerageService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();

        $receipts = BrokerageReceipt::query()
            ->with(['booking.plot.project', 'booking.seller.user', 'confirmer'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where('invoice_number', 'like', $term)
                    ->orWhereHas('booking', fn ($q) => $q->where('booking_number', 'like', $term));
            })
            ->when($fromDate !== '', fn ($q) => $q->whereDate('cleared_date', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('cleared_date', '<=', $toDate))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.brokerage.index', [
            'receipts' => $receipts,
            'bookings' => Booking::query()->with(['plot.project', 'lead', 'seller.user'])->whereNull('cancelled_at')->latest()->get(),
            'search' => $search,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function store(StoreBrokerageReceiptRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $booking = Booking::query()->findOrFail($data['booking_id']);

        $result = $this->brokerageService->confirmReceipt($request->user(), $booking, $data);

        return $this->respondWithResult($request, $result, 'admin.brokerage.index');
    }

    public function update(Request $request, BrokerageReceipt $receipt): RedirectResponse
    {
        $validated = $request->validate([
            'gross_brokerage' => ['required', 'numeric', 'min:1'],
            'gst_tax_component' => ['nullable', 'numeric', 'min:0'],
            'external_broker_share' => ['nullable', 'numeric', 'min:0'],
            'cleared_amount' => ['nullable', 'numeric', 'min:1'],
            'cleared_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:255'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->brokerageService->updateReceipt($request->user(), $receipt, $validated);

        return $this->respondWithResult($request, $result, 'admin.brokerage.index');
    }
}
