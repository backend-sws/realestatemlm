<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Models\Announcement;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\PayoutLine;
use App\Models\Project;
use App\Models\RankSlab;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\ServiceResult;
use Illuminate\Support\Collection;

class AssociatePortalService extends BaseService
{
    public function __construct(
        private readonly BusinessVolumeService $volumeService,
        private readonly RankQualificationService $rankService,
        private readonly RewardService $rewardService,
        private readonly LeadService $leadService,
    ) {}

    /**
     * Build the privacy-scoped Associate Portal dashboard & sub-tab payload (A16).
     * Never exposes downline PAN, bank details, email, or mobile numbers.
     *
     * @return array<string, mixed>
     */
    public function getPortalPayload(Associate $associate): array
    {
        $associate->loadMissing(['user', 'sponsor.user']);
        $settings = CompanySettings::query()->latest('policy_version')->first();

        $totals = $this->volumeService->totalsForAssociate($associate, $settings?->qualification_period);
        $rankEval = $this->rankService->evaluateAssociate($associate, $settings, allowDraftFallback: true);

        $nextSlab = null;
        $progressPercent = 100.0;

        if ($settings !== null) {
            $nextSlab = RankSlab::query()
                ->where('policy_version', $settings->policy_version)
                ->where('rank_level', '>', $rankEval['rank_level'])
                ->orderBy('rank_level')
                ->first();

            if ($nextSlab !== null && (float) $nextSlab->group_business_min > 0.0) {
                $progressPercent = min(
                    100.0,
                    round(($totals['group_business'] / (float) $nextSlab->group_business_min) * 100, 1)
                );
            }
        }

        $directIncome = (float) CommissionLedger::query()
            ->where('associate_id', $associate->id)
            ->where('income_type', IncomeType::Direct->value)
            ->where('status', '!=', CommissionStatus::Reversed->value)
            ->sum('amount');

        $teamIncome = (float) CommissionLedger::query()
            ->where('associate_id', $associate->id)
            ->where('income_type', IncomeType::Team->value)
            ->where('status', '!=', CommissionStatus::Reversed->value)
            ->sum('amount');

        $paidTotal = (float) PayoutLine::query()
            ->where('associate_id', $associate->id)
            ->where('paid_status', 'PAID')
            ->sum('payable_amount');

        $pendingCommission = (float) CommissionLedger::query()
            ->where('associate_id', $associate->id)
            ->whereIn('status', [
                CommissionStatus::Pending->value,
                CommissionStatus::Eligible->value,
                CommissionStatus::Approved->value,
                CommissionStatus::Payable->value,
            ])
            ->sum('amount');

        $downlineRows = $this->getSafeDownlineList($associate, $settings);

        return [
            'associate' => $associate,
            'settings' => $settings,
            'selfBusiness' => $totals['self_business'],
            'groupBusiness' => $totals['group_business'],
            'rankEval' => $rankEval,
            'nextSlab' => $nextSlab,
            'progressPercent' => $progressPercent,
            'directIncome' => round($directIncome, 2),
            'teamIncome' => round($teamIncome, 2),
            'paidTotal' => round($paidTotal, 2),
            'pendingCommission' => round($pendingCommission, 2),
            'downlines' => $downlineRows,
            'myLeads' => Lead::query()->with('interestedProject')->where('owner_associate_id', $associate->id)->latest()->limit(30)->get(),
            'myVisits' => SiteVisit::query()->with(['lead', 'project'])->where('assigned_associate_id', $associate->id)->latest('scheduled_at')->limit(20)->get(),
            'myBookings' => Booking::query()->with(['lead', 'plot.project'])->where('seller_associate_id', $associate->id)->latest()->limit(30)->get(),
            'commissionEntries' => CommissionLedger::query()->with(['booking.plot'])->where('associate_id', $associate->id)->latest()->limit(40)->get(),
            'payoutLines' => PayoutLine::query()->with('batch')->where('associate_id', $associate->id)->latest()->limit(20)->get(),
            'rewardCatalog' => $this->rewardService->listCatalogForAssociate($associate, $settings),
            'announcements' => Announcement::query()->where('is_active', true)->orderByDesc('is_pinned')->latest('published_at')->limit(15)->get(),
            'tickets' => $associate->supportTickets()->latest()->limit(20)->get(),
            'activeProjects' => Project::query()->where('status', 'ACTIVE')->orderBy('name')->get(),
        ];
    }

    /**
     * Collect BFS downline summary up to 5 levels with zero cross-member PII (A16).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function getSafeDownlineList(Associate $root, ?CompanySettings $settings = null, int $maxDepth = 5): Collection
    {
        $rows = collect();
        $visited = [$root->id => true];
        $frontier = [$root->id];

        for ($depth = 1; $depth <= $maxDepth && $frontier !== []; $depth++) {
            $children = Associate::query()
                ->with('user:id,name')
                ->whereIn('sponsor_id', $frontier)
                ->get(['id', 'user_id', 'associate_code', 'sponsor_id', 'kyc_status', 'status', 'activated_at', 'created_at']);

            $nextFrontier = [];
            foreach ($children as $child) {
                if (isset($visited[$child->id])) {
                    continue;
                }
                $visited[$child->id] = true;
                $nextFrontier[] = $child->id;

                $vol = $this->volumeService->totalsForAssociate($child, $settings?->qualification_period);

                $rows->push([
                    'associate_code' => $child->associate_code,
                    'name' => $child->user?->name ?? 'Associate',
                    'depth' => $depth,
                    'kyc_status' => $child->kyc_status->label(),
                    'status' => $child->status,
                    'self_business' => $vol['self_business'],
                    'group_business' => $vol['group_business'],
                    'joined_at' => ($child->activated_at ?? $child->created_at)?->format('d M Y') ?? '—',
                ]);
            }

            $frontier = $nextFrontier;
        }

        return $rows;
    }

    /**
     * Allow an active associate to submit a client lead (attributed strictly to themselves).
     *
     * @param  array<string, mixed>  $data
     */
    public function submitClientLead(User $actor, Associate $associate, array $data): ServiceResult
    {
        $data['owner_associate_id'] = $associate->id;
        $data['source'] = $data['source'] ?? 'ASSOCIATE_REFERRAL';
        $data['consent_given'] = true;

        return $this->leadService->createLead($actor, $data);
    }
}
