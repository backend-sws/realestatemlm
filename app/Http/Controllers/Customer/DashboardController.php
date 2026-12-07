<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Plot;
use App\Services\CustomerPortalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly CustomerPortalService $portalService,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        $activeTab = in_array($tab, ['bookings', 'plots'], true) ? $tab : 'bookings';

        $projectId = $request->filled('project_id') ? $request->integer('project_id') : null;
        $search = $request->string('search')->toString();

        return view('customer.dashboard', [
            ...$this->portalService->getDashboardPayload($request->user(), $projectId, $search),
            'activeTab' => $activeTab,
        ]);
    }

    public function invoice(Request $request, Booking $booking): View
    {
        return view('customer.invoice', $this->portalService->getAuthorizedBookingInvoice($request->user(), $booking));
    }

    public function inquirePlot(Request $request, Plot $plot): RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:300'],
        ]);

        $result = $this->portalService->requestPlotCallback($request->user(), $plot, $validated['notes'] ?? null);

        return $this->respondWithResult($request, $result, 'customer.dashboard', ['tab' => 'plots']);
    }
}
