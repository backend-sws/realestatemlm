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
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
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

        $activeTab = in_array($request->string('tab')->toString(), ['overview', 'profile', 'direct-members', 'downline-members', 'network', 'leads', 'income', 'rewards', 'kyc', 'support', 'plots', 'plot-availability', 'team-plots', 'plan', 'business-datewise', 'emi-report'], true)
            ? $request->string('tab')->toString()
            : 'overview';

        $fromDate = $request->string('from_date')->toString() ?: null;
        $toDate = $request->string('to_date')->toString() ?: null;
        $search = $request->string('search')->toString() ?: null;
        $projectId = $request->filled('project_id') ? $request->integer('project_id') : null;
        $blockId = $request->filled('project_block_id') ? $request->integer('project_block_id') : null;

        $payload = $this->portalService->getPortalPayload($associate, $fromDate, $toDate, $search, $projectId, $blockId);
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

    public function welcomeLetter(Request $request): View
    {
        $user = $request->user()->load('associate');
        $associate = $user->associate;
        abort_if($associate === null, 403, 'Associate profile is required.');

        $settings = CompanySettings::query()->latest('policy_version')->first();

        return view('associate.welcome-letter', [
            'associate' => $associate,
            'user' => $user,
            'settings' => $settings,
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $associate = $user->associate;
        abort_if($associate === null, 403, 'Associate profile is required.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'mobile' => ['required', 'string', 'min:10', 'max:20', Rule::unique('users', 'mobile')->ignore($user->id)],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'father_husband_name' => ['nullable', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'date_of_birth' => ['nullable', 'date'],
            'aadhar_number' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'pincode' => ['nullable', 'string', 'regex:/^[1-9][0-9]{5}$/'],
            'address' => ['nullable', 'string', 'max:255'],
            'nominee_name' => ['nullable', 'string', 'max:150'],
            'nominee_relation' => ['nullable', 'string', 'max:80'],
            'profile_photo' => ['nullable', 'image', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $user->password)) {
                return back()
                    ->withInput($request->except(['current_password', 'new_password', 'new_password_confirmation']))
                    ->withErrors(['current_password' => 'Current password is incorrect.']);
            }
            $user->password = $validated['new_password'];
        }

        if ($request->boolean('remove_photo') && $user->profile_photo_path) {
            Storage::disk('local')->delete($user->profile_photo_path);
            $user->profile_photo_path = null;
        }

        if ($request->hasFile('profile_photo')) {
            if ($user->profile_photo_path) {
                Storage::disk('local')->delete($user->profile_photo_path);
            }
            $user->profile_photo_path = $request->file('profile_photo')->store("avatars/{$user->id}", 'local');
        }

        $user->name = $validated['name'];
        $user->mobile = $validated['mobile'];
        $user->email = $validated['email'];
        $user->save();

        $associate->update([
            'father_husband_name' => $validated['father_husband_name'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'aadhar_number' => $validated['aadhar_number'] ?? null,
            'country' => $validated['country'] ?? 'India',
            'state' => $validated['state'] ?? null,
            'city' => $validated['city'] ?? null,
            'landmark' => $validated['landmark'] ?? null,
            'pincode' => $validated['pincode'] ?? null,
            'address' => $validated['address'] ?? null,
            'nominee_name' => $validated['nominee_name'] ?? null,
            'nominee_relation' => $validated['nominee_relation'] ?? null,
        ]);

        return redirect()
            ->route('associate.dashboard', ['tab' => 'profile'])
            ->with('status', 'Associate profile updated successfully.');
    }
}
