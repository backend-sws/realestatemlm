<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Services\AssociateService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AssociateManagementController extends Controller
{
    public function __construct(
        private readonly AssociateService $associateService,
    ) {}

    public function create(): View
    {
        return view('admin.associates.create', [
            'defaultCommissionRate' => (float) (CompanySettings::current()->default_commission_rate ?? 5.0),
        ]);
    }

    public function kycReport(Request $request): View
    {
        $kycFilter = $request->string('kyc_status')->toString();
        $search = trim($request->string('search')->toString());
        $docsOnly = $request->boolean('docs_only');

        $associates = Associate::query()
            ->with(['user'])
            ->when($kycFilter !== '', fn ($q) => $q->where('kyc_status', $kycFilter))
            ->when($docsOnly, function ($q): void {
                $q->where(function ($dq): void {
                    $dq->whereNotNull('pan_document_path')
                        ->orWhereNotNull('aadhar_document_path')
                        ->orWhereNotNull('bank_proof_path');
                });
            })
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('associate_code', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term)->orWhere('mobile', 'like', $term));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.associates.kyc-report', [
            'associates' => $associates,
            'kycStatuses' => KycStatus::cases(),
            'kycFilter' => $kycFilter,
            'search' => $search,
            'docsOnly' => $docsOnly,
            'counts' => [
                'pending' => Associate::query()->where('kyc_status', KycStatus::Pending->value)->count(),
                'verified' => Associate::query()->where('kyc_status', KycStatus::Verified->value)->count(),
                'rejected' => Associate::query()->where('kyc_status', KycStatus::Rejected->value)->count(),
            ],
        ]);
    }

    public function quickKycDecision(Request $request, Associate $associate): RedirectResponse
    {
        $validated = $request->validate([
            'kyc_status' => ['required', 'string', 'in:PENDING,VERIFIED,REJECTED'],
            'reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $result = $this->associateService->updateKycAndBank($request->user(), $associate, [
            'kyc_status' => $validated['kyc_status'],
            'status' => $associate->status,
            'reason' => $validated['reason'],
        ]);

        return $this->respondWithResult($request, $result, 'admin.associates.kyc-report');
    }

    public function businessReport(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();

        $associates = Associate::query()
            ->with(['user'])
            ->when($search !== '', function ($query) use ($search): void {
                $term = '%'.$search.'%';
                $query->where(function ($q) use ($term): void {
                    $q->where('associate_code', 'like', $term)
                        ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $term));
                });
            })
            ->orderBy('associate_code')
            ->paginate(25)
            ->withQueryString();

        $ids = $associates->pluck('id')->all();

        $businessMap = DB::table('sale_payments')
            ->join('bookings', 'bookings.id', '=', 'sale_payments.booking_id')
            ->whereIn('bookings.seller_associate_id', $ids)
            ->whereNull('bookings.cancelled_at')
            ->where('sale_payments.paid_amount', '>', 0)
            ->whereNotIn('sale_payments.verification_status', ['PENDING', 'REJECTED'])
            ->when($fromDate !== '', fn ($q) => $q->whereDate('sale_payments.paid_at', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('sale_payments.paid_at', '<=', $toDate))
            ->select(
                'bookings.seller_associate_id as associate_id',
                DB::raw('SUM(sale_payments.paid_amount) as total_business'),
                DB::raw('COUNT(DISTINCT bookings.id) as booking_count'),
            )
            ->groupBy('bookings.seller_associate_id')
            ->get()
            ->keyBy('associate_id');

        $commissionMap = CommissionLedger::query()
            ->whereIn('associate_id', $ids)
            ->when($fromDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->select('associate_id', DB::raw('SUM(amount) as total_commission'))
            ->groupBy('associate_id')
            ->get()
            ->keyBy('associate_id');

        return view('admin.associates.business-report', [
            'associates' => $associates,
            'businessMap' => $businessMap,
            'commissionMap' => $commissionMap,
            'defaultCommissionRate' => (float) (CompanySettings::current()->default_commission_rate ?? 5.0),
            'search' => $search,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function loginReport(Request $request): View
    {
        $name = trim($request->string('name')->toString());
        $mobile = trim($request->string('mobile')->toString());
        $associateId = trim($request->string('associate_id')->toString());
        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();

        $associates = Associate::query()
            ->with(['user'])
            ->when($name !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('name', 'like', "%{$name}%")))
            ->when($mobile !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->where('mobile', 'like', "%{$mobile}%")))
            ->when($associateId !== '', fn ($q) => $q->where('associate_code', 'like', "%{$associateId}%"))
            ->when($fromDate !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->whereDate('last_login_at', '>=', $fromDate)))
            ->when($toDate !== '', fn ($q) => $q->whereHas('user', fn ($uq) => $uq->whereDate('last_login_at', '<=', $toDate)))
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.associates.login-report', [
            'associates' => $associates,
            'name' => $name,
            'mobile' => $mobile,
            'associateId' => $associateId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }
}
