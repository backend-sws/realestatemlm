<?php

declare(strict_types=1);

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Plot;
use App\Services\CustomerPortalService;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    use NormalizesContact;

    public function __construct(
        private readonly CustomerPortalService $portalService,
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();
        $activeTab = in_array($tab, ['overview', 'bookings', 'plots', 'profile', 'support'], true) ? $tab : 'overview';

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

    public function updateProfile(Request $request): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['required', 'email', 'max:160'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'pincode' => ['nullable', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'date_of_birth' => ['nullable', 'date'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relation' => ['nullable', 'string', 'max:80'],
            'profile_photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ], [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'pincode.regex' => 'Enter a valid 6-digit Indian PIN code.',
            'pan_number.regex' => 'Enter a valid 10-character PAN number (e.g. ABCDE1234F).',
        ]);

        $result = $this->portalService->updateProfile(
            $request->user(),
            $validated,
            $request->file('profile_photo'),
        );

        return $this->respondWithResult($request, $result, 'customer.dashboard', ['tab' => 'profile']);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', 'string', 'in:BOOKING,PAYMENT,INVOICE,SITE_VISIT,PROFILE,GENERAL'],
            'subject' => ['required', 'string', 'min:4', 'max:150'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $result = $this->portalService->raiseSupportTicket($request->user(), $validated);

        return $this->respondWithResult($request, $result, 'customer.dashboard', ['tab' => 'support']);
    }
}
