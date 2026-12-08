<?php

declare(strict_types=1);

namespace App\Http\Controllers\Associate;

use App\Http\Controllers\Controller;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\PayoutLine;
use App\Models\RankSlab;
use App\Services\AssociatePortalService;
use App\Services\AssociateService;
use App\Services\RewardService;
use App\Services\SupportAndAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        private readonly AssociatePortalService $portalService,
        private readonly AssociateService $associateService,
        private readonly RewardService $rewardService,
        private readonly SupportAndAnnouncementService $supportService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user()->load(['associate.sponsor.user']);
        $associate = $user->associate;

        abort_if($associate === null, 403, 'Associate profile is required.');

        $activeTab = in_array($request->string('tab')->toString(), ['overview', 'network', 'leads', 'income', 'rewards', 'kyc', 'support', 'plots', 'team-plots', 'plan', 'business-datewise', 'emi-report'], true)
            ? $request->string('tab')->toString()
            : 'overview';

        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;

        $payload = $this->portalService->getPortalPayload($associate, $fromDate, $toDate, $search);
        $payload['user'] = $user;
        $payload['activeTab'] = $activeTab;

        return view('associate.dashboard', $payload);
    }

    public function storeLead(Request $request): RedirectResponse
    {
        $associate = $request->user()->associate;
        abort_if($associate === null, 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'min:10', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'city' => ['nullable', 'string', 'max:100'],
            'budget' => ['nullable', 'numeric', 'min:0'],
            'interested_project_id' => ['nullable', 'integer', 'exists:projects,id'],
        ]);

        $result = $this->portalService->submitClientLead($request->user(), $associate, $validated);

        return $this->respondWithResult($request, $result, 'associate.dashboard', ['tab' => 'leads']);
    }

    public function claimReward(Request $request, RankSlab $slab): RedirectResponse
    {
        $associate = $request->user()->associate;
        abort_if($associate === null, 403);

        $result = $this->rewardService->submitClaim($request->user(), $associate, $slab);

        return $this->respondWithResult($request, $result, 'associate.dashboard', ['tab' => 'rewards']);
    }

    public function storeTicket(Request $request): RedirectResponse
    {
        $associate = $request->user()->associate;
        abort_if($associate === null, 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'in:KYC,COMMISSION,LEAD,PLOT,OTHER'],
            'subject' => ['required', 'string', 'min:3', 'max:150'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $result = $this->supportService->createTicket($request->user(), $associate, $validated);

        return $this->respondWithResult($request, $result, 'associate.dashboard', ['tab' => 'support']);
    }

    public function submitKyc(Request $request): RedirectResponse
    {
        $associate = $request->user()->associate;
        abort_if($associate === null, 403);

        $validated = $request->validate([
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'bank_account_number' => ['nullable', 'string', 'min:6', 'max:24'],
            'account_holder_name' => ['nullable', 'string', 'max:150'],
            'ifsc_code' => ['required', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_name' => ['required', 'string', 'min:2', 'max:100'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'in:Savings,Current'],
            'pan_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'bank_proof' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'aadhar_document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'pan_number.regex' => 'Enter a valid 10-character PAN number (e.g. ABCDE1234F).',
            'ifsc_code.regex' => 'Enter a valid 11-character IFSC code (e.g. SBIN0001234).',
        ]);

        $result = $this->associateService->submitSelfKycAndBank(
            $request->user(),
            $associate,
            $validated,
            $request->file('pan_document'),
            $request->file('bank_proof'),
            $request->file('aadhar_document'),
        );

        return $this->respondWithResult($request, $result, 'associate.dashboard', ['tab' => 'kyc']);
    }

    public function payoutStatement(Request $request, PayoutLine $payoutLine): View
    {
        $associate = $request->user()->associate;
        abort_if($associate === null || $payoutLine->associate_id !== $associate->id, 403);

        $payoutLine->load(['batch', 'associate.user']);
        $settings = CompanySettings::query()->first();

        $entries = CommissionLedger::query()
            ->with(['booking.lead', 'booking.plot'])
            ->where('associate_id', $associate->id)
            ->where('payout_batch_id', $payoutLine->payout_batch_id)
            ->orderBy('id')
            ->get();

        return view('associate.payout-statement', [
            'associate' => $associate,
            'user' => $request->user(),
            'payoutLine' => $payoutLine,
            'batch' => $payoutLine->batch,
            'entries' => $entries,
            'settings' => $settings,
        ]);
    }
}
