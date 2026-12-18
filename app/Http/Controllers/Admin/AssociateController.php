<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminAssociateRequest;
use App\Http\Requests\Admin\UpdateAssociateKycRequest;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Services\AssociateService;
use App\Traits\NormalizesContact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssociateController extends Controller
{
    use NormalizesContact;

    public function __construct(
        private readonly AssociateService $associateService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $kycFilter = $request->string('kyc_status')->toString();
        $statusFilter = $request->string('status')->toString();
        $defaultRate = (float) (CompanySettings::current()->default_commission_rate ?? 5.0);

        return view('admin.associates.index', [
            'associates' => $this->associateService->listAssociates($search, $kycFilter, $statusFilter),
            'defaultCommissionRate' => $defaultRate,
            'search' => $search,
            'kycFilter' => $kycFilter,
            'statusFilter' => $statusFilter,
            'kycStatuses' => KycStatus::cases(),
        ]);
    }

    public function store(StoreAdminAssociateRequest $request): RedirectResponse
    {
        $result = $this->associateService->createAssociateByAdmin($request->user(), $request->validated());

        $response = $this->respondWithResult($request, $result, 'admin.associates.index');

        if ($result->success && $result->data instanceof Associate) {
            $associate = $result->data->loadMissing('user');
            $response->with('created_associate_credentials', [
                'name' => $associate->user?->name,
                'associate_code' => $associate->associate_code,
                'referral_code' => $associate->referral_code,
                'email' => $associate->user?->email,
                'mobile' => $associate->user?->mobile,
                'password' => (string) $request->validated('password'),
            ]);
        }

        return $response;
    }

    public function update(Request $request, Associate $associate): RedirectResponse
    {
        if ($request->filled('mobile')) {
            $normalized = $this->normalizeMobile((string) $request->input('mobile'));
            if ($normalized !== null) {
                $request->merge(['mobile' => $normalized]);
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'mobile' => ['required', 'string', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'mobile')->ignore($associate->user_id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($associate->user_id)],
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'commission_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'father_husband_name' => ['nullable', 'string', 'max:120'],
            'gender' => ['nullable', 'string', 'in:Male,Female,Other'],
            'religion' => ['nullable', 'string', 'max:60'],
            'caste' => ['nullable', 'string', 'max:60'],
            'address' => ['nullable', 'string', 'max:500'],
            'country' => ['nullable', 'string', 'max:80'],
            'state' => ['nullable', 'string', 'max:80'],
            'district' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'landmark' => ['nullable', 'string', 'max:150'],
            'pincode' => ['nullable', 'string', 'regex:/^\d{6}$/'],
            'date_of_birth' => ['nullable', 'date', 'before:today'],
            'pan_number' => ['nullable', 'string', 'regex:/^[A-Za-z]{5}[0-9]{4}[A-Za-z]{1}$/'],
            'aadhar_number' => ['nullable', 'string', 'max:20'],
            'nominee_name' => ['nullable', 'string', 'max:120'],
            'nominee_relation' => ['nullable', 'string', 'max:60'],
            'account_holder_name' => ['nullable', 'string', 'max:150'],
            'bank_account_number' => ['nullable', 'string', 'min:6', 'max:24'],
            'ifsc_code' => ['nullable', 'string', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'account_type' => ['nullable', 'string', 'in:Savings,Current'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        if (blank($validated['email'] ?? null)) {
            $validated['email'] = strtolower($associate->associate_code).'@associate.local';
        }

        $result = $this->associateService->updateBasicInfo($request->user(), $associate, $validated);

        return $this->respondWithResult($request, $result, 'admin.associates.index');
    }

    public function destroy(Request $request, Associate $associate): RedirectResponse
    {
        $result = $this->associateService->softDeleteAssociate(
            $request->user(),
            $associate,
            $request->string('reason')->toString() ?: null,
        );

        return $this->respondWithResult($request, $result, 'admin.associates.index');
    }

    public function updatePassword(Request $request, Associate $associate): RedirectResponse
    {
        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $result = $this->associateService->updatePassword(
            $request->user(),
            $associate,
            (string) $validated['password'],
            $validated['reason'] ?? null,
        );

        return $this->respondWithResult($request, $result, 'admin.associates.index');
    }

    public function show(Request $request, Associate $associate): View
    {
        $associate->load(['user']);
        $payload = $this->associateService->getMaskedProfileForViewer($request->user(), $associate);
        $payload['kycStatuses'] = KycStatus::cases();
        $payload['defaultCommissionRate'] = (float) (CompanySettings::current()->default_commission_rate ?? 5.0);
        $payload['recentBookings'] = Booking::query()
            ->with(['lead', 'plot.project', 'payments'])
            ->where('seller_associate_id', $associate->id)
            ->latest()
            ->limit(25)
            ->get();

        return view('admin.associates.show', $payload);
    }

    public function updateKyc(UpdateAssociateKycRequest $request, Associate $associate): RedirectResponse
    {
        $result = $this->associateService->updateKycAndBank(
            $request->user(),
            $associate,
            $request->validated(),
            $request->file('pan_document'),
            $request->file('bank_proof'),
            $request->file('aadhar_document'),
        );

        return $this->respondWithResult($request, $result, 'admin.associates.show', ['associate' => $associate->id]);
    }
}
