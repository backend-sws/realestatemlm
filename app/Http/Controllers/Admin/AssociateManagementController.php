<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\KycStatus;
use App\Http\Controllers\Controller;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\AuditLog;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\RankSlab;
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
            'sponsors' => Associate::query()->with('user')->where('status', 'ACTIVE')->orderBy('associate_code')->get(),
            'rankSlabs' => RankSlab::query()->orderBy('rank_level')->get(),
            'showLegacyBusinessFields' => (bool) (CompanySettings::query()->latest('policy_version')->value('show_legacy_business_fields') ?? true),
        ]);
    }

    public function kycReport(Request $request): View
    {
        $kycFilter = $request->string('kyc_status')->toString();
        $search = trim($request->string('search')->toString());
        $docsOnly = $request->boolean('docs_only');

        $associates = Associate::query()
            ->with(['user', 'sponsor.user'])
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

    public function directDownlineReport(Request $request): View
    {
        return view('admin.associates.downline-report', $this->buildDownlinePayload($request, directOnly: true));
    }

    public function downlineReport(Request $request): View
    {
        return view('admin.associates.downline-report', $this->buildDownlinePayload($request, directOnly: false));
    }

    /**
     * @return array<string, mixed>
     */
    private function buildDownlinePayload(Request $request, bool $directOnly = false): array
    {
        $associates = Associate::query()->with('user')->orderBy('associate_code')->get();
        $selectedId = $request->integer('associate_id');
        if ($selectedId === 0 && $associates->isNotEmpty()) {
            $selectedId = $associates->first()->id;
        }

        $selectedAssociate = $selectedId > 0
            ? Associate::query()->with(['user', 'sponsor.user', 'rankSlab'])->find($selectedId)
            : null;

        $downlineRows = collect();
        if ($selectedAssociate !== null) {
            $all = Associate::query()
                ->with(['user', 'sponsor.user', 'rankSlab'])
                ->withSum('businessLedgers as self_business_sum', 'self_business_delta')
                ->get();

            $bySponsor = $all->groupBy('sponsor_id');
            $visited = [$selectedAssociate->id => true];

            $walk = function (int $parentId, int $level) use (&$walk, $bySponsor, &$visited, &$downlineRows, $directOnly): void {
                foreach ($bySponsor->get($parentId, collect()) as $child) {
                    if (isset($visited[$child->id])) {
                        continue;
                    }
                    $visited[$child->id] = true;
                    $downlineRows->push([
                        'level' => $level,
                        'associate' => $child,
                        'self_business' => (float) ($child->self_business_sum ?? 0),
                    ]);
                    if (! $directOnly && $level < 12) {
                        $walk($child->id, $level + 1);
                    }
                }
            };

            $walk($selectedAssociate->id, 1);
        }

        return [
            'associates' => $associates,
            'selectedAssociate' => $selectedAssociate,
            'selectedId' => $selectedId,
            'downlineRows' => $downlineRows,
            'directOnly' => $directOnly,
        ];
    }

    public function businessReport(Request $request): View
    {
        $search = trim($request->string('search')->toString());
        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();

        $associates = Associate::query()
            ->with(['user', 'sponsor.user', 'rankSlab'])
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

        $businessMap = AssociateBusinessLedger::query()
            ->whereIn('associate_id', $ids)
            ->when($fromDate !== '', fn ($q) => $q->whereDate('created_at', '>=', $fromDate))
            ->when($toDate !== '', fn ($q) => $q->whereDate('created_at', '<=', $toDate))
            ->select('associate_id', DB::raw('SUM(self_business_delta) as total_business'), DB::raw('COUNT(*) as booking_count'))
            ->groupBy('associate_id')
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
            'search' => $search,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function editRankForm(Request $request): View
    {
        $associates = Associate::query()->with(['user', 'rankSlab'])->whereNull('leadership_type')->orderBy('associate_code')->get();
        $rankSlabs = RankSlab::query()->orderBy('rank_level')->get();
        $selectedId = $request->integer('associate_id');

        return view('admin.associates.edit-rank', [
            'associates' => $associates,
            'rankSlabs' => $rankSlabs,
            'selectedId' => $selectedId,
        ]);
    }

    public function updateRank(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'associate_id' => ['required', 'integer', 'exists:associates,id'],
            'rank_slab_id' => ['required', 'integer', 'exists:rank_slabs,id'],
            'reason' => ['required', 'string', 'min:4', 'max:255'],
        ]);

        $associate = Associate::query()->findOrFail($validated['associate_id']);
        if ($associate->isLeadershipAccount()) {
            return back()->withInput()->withErrors(['associate_id' => 'Director and Company ID accounts are locked at 1% fixed commission and cannot use Rank Slabs.']);
        }
        $oldSlabId = $associate->rank_slab_id;
        $associate->update(['rank_slab_id' => $validated['rank_slab_id']]);

        AuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => 'ASSOCIATE_RANK_UPDATED',
            'entity_type' => Associate::class,
            'entity_id' => $associate->id,
            'before_state' => ['rank_slab_id' => $oldSlabId],
            'after_state' => ['rank_slab_id' => $validated['rank_slab_id']],
            'reason' => $validated['reason'],
            'ip_address' => $request->ip(),
            'user_agent' => substr((string) $request->userAgent(), 0, 500),
        ]);

        return redirect()
            ->route('admin.associates.edit-rank', ['associate_id' => $associate->id])
            ->with('status', 'Associate rank updated for '.$associate->associate_code.'.');
    }

    public function loginReport(Request $request): View
    {
        $name = trim($request->string('name')->toString());
        $mobile = trim($request->string('mobile')->toString());
        $associateId = trim($request->string('associate_id')->toString());
        $fromDate = $request->string('from_date')->toString();
        $toDate = $request->string('to_date')->toString();

        $associates = Associate::query()
            ->with(['user', 'rankSlab'])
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
