<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminAssociateRequest;
use App\Http\Requests\Admin\UpdateAssociateKycRequest;
use App\Models\Associate;
use App\Services\AssociateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssociateController extends Controller
{
    public function __construct(
        private readonly AssociateService $associateService,
    ) {}

    public function index(Request $request): View
    {
        $search = $request->string('search')->toString();
        $kycFilter = $request->string('kyc_status')->toString();

        return view('admin.associates.index', [
            'associates' => $this->associateService->listAssociates($search, $kycFilter),
            'search' => $search,
            'kycFilter' => $kycFilter,
            'kycStatuses' => KycStatus::cases(),
        ]);
    }

    public function store(StoreAdminAssociateRequest $request): RedirectResponse
    {
        $result = $this->associateService->createAssociateByAdmin($request->user(), $request->validated());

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
