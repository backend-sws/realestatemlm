<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\CommissionStatus;
use App\Http\Controllers\Controller;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Services\BusinessVolumeService;
use App\Services\CommissionEngineService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommissionController extends Controller
{
    public function __construct(
        private readonly CommissionEngineService $commissionEngine,
        private readonly BusinessVolumeService $volumeService,
    ) {}

    public function index(Request $request): View
    {
        $activeTab = in_array($request->string('tab')->toString(), ['preview', 'ledger', 'volume'], true)
            ? $request->string('tab')->toString()
            : 'preview';

        $search = $request->string('search')->toString();
        $statusFilter = $request->string('status')->toString();
        $selectedBookingId = $request->integer('booking_id') ?: null;

        $eligibleBookings = Booking::query()
            ->with(['lead', 'plot.project', 'seller.user', 'commissionLedgers'])
            ->whereNotNull('eligible_at')
            ->whereNull('cancelled_at')
            ->latest('eligible_at')
            ->get();

        $selectedBooking = $selectedBookingId !== null
            ? $eligibleBookings->firstWhere('id', $selectedBookingId)
            : $eligibleBookings->first();

        $preview = null;
        if ($selectedBooking !== null) {
            try {
                $preview = $this->commissionEngine->previewDistribution($selectedBooking, simulateVolumeCredit: true);
            } catch (\Throwable) {
                $preview = null;
            }
        }

        $ledgers = CommissionLedger::query()
            ->with(['booking.plot.project', 'associate.user', 'approver'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.trim($search).'%';
                $query->where('idempotency_key', 'like', $term)
                    ->orWhereHas('booking', fn ($q) => $q->where('booking_number', 'like', $term))
                    ->orWhereHas('associate', fn ($q) => $q->where('associate_code', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term)));
            })
            ->when($statusFilter !== '', fn ($q) => $q->where('status', $statusFilter))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $volumeLedgers = AssociateBusinessLedger::query()
            ->with(['associate.user', 'booking.plot'])
            ->latest()
            ->paginate(15, ['*'], 'volume_page')
            ->withQueryString();

        return view('admin.commissions.index', [
            'activeTab' => $activeTab,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
            'eligibleBookings' => $eligibleBookings,
            'selectedBooking' => $selectedBooking,
            'preview' => $preview,
            'ledgers' => $ledgers,
            'volumeLedgers' => $volumeLedgers,
            'commissionStatuses' => CommissionStatus::cases(),
            'search' => $search,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function generate(Request $request, Booking $booking): RedirectResponse
    {
        $result = $this->commissionEngine->generateForBooking($request->user(), $booking);

        return $this->respondWithResult($request, $result, 'admin.commissions.index', ['tab' => 'ledger']);
    }

    public function decide(Request $request, CommissionLedger $entry): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:APPROVE,HOLD'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->commissionEngine->decideEntry($request->user(), $entry, $validated['decision'], $validated['reason']);

        return $this->respondWithResult($request, $result, 'admin.commissions.index', ['tab' => 'ledger']);
    }

    public function creditVolume(Request $request, Booking $booking): RedirectResponse
    {
        $result = $this->volumeService->creditSaleVolume($request->user(), $booking);

        return $this->respondWithResult($request, $result, 'admin.commissions.index', ['tab' => 'volume']);
    }
}
