<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminAssociateRequest;
use App\Http\Requests\Admin\UpdateAssociateKycRequest;
use App\Models\Associate;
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

        return view('admin.associates.index', [
            'associates' => $this->associateService->listAssociates($search, $kycFilter, $statusFilter),
            'search' => $search,
            'kycFilter' => $kycFilter,
            'statusFilter' => $statusFilter,
            'kycStatuses' => KycStatus::cases(),
        ]);
    }

    public function store(StoreAdminAssociateRequest $request): RedirectResponse
    {
        $result = $this->associateService->createAssociateByAdmin($request->user(), $request->validated());

        return $this->respondWithResult($request, $result, 'admin.associates.index');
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
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($associate->user_id)],
            'status' => ['required', 'string', 'in:ACTIVE,INACTIVE,SUSPENDED'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $result = $this->associateService->updateBasicInfo($request->user(), $associate, $validated);

        return $this->respondWithResult($request, $result, 'admin.associates.index');
    }

    public function show(Request $request, Associate $associate): View
    {
        $payload = $this->associateService->getMaskedProfileForViewer($request->user(), $associate);
        $payload['kycStatuses'] = KycStatus::cases();

        return view('admin.associates.show', $payload);
    }

    public function updateKyc(UpdateAssociateKycRequest $request, Associate $associate): RedirectResponse
    {
        $result = $this->associateService->updateKycAndBank($request->user(), $associate, $request->validated());

        return $this->respondWithResult($request, $result, 'admin.associates.show', ['associate' => $associate->id]);
    }
}
