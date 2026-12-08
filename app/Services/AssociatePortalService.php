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
use App\Models\LandingInquiry;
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
        private readonly AssociateService $associateService,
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
        $downlineTree = $this->getSafeDownlineTree($associate, $settings);
        $referredCustomers = $this->getReferredCustomersSummary($associate);
        $referredInquiries = LandingInquiry::query()
            ->where('referred_by_associate_id', $associate->id)
            ->latest()
            ->limit(30)
            ->get();

        $teamInviteUrl = route('register', ['ref' => $associate->referral_code]);
        $customerLandingUrl = route('landing', ['ref' => $associate->referral_code]);
        $customerSignupUrl = route('customer.register', ['ref' => $associate->referral_code]);
        $companyName = $settings?->company_name ?? config('app.name');

        $customerShareMsg = rawurlencode("Explore verified RERA plots at {$companyName}. Register or request a site visit using my advisor link: {$customerLandingUrl}");
        $teamShareMsg = rawurlencode("Join my Real Estate Associate team at {$companyName} using my Sponsor Code ({$associate->referral_code}): {$teamInviteUrl}");

        $referralStats = [
            'clicks' => (int) $associate->referral_clicks,
            'team_joined_count' => $downlineRows->where('depth', 1)->count(),
            'total_team_count' => $downlineRows->count(),
            'customers_joined_count' => $referredCustomers->count(),
            'inquiries_count' => $referredInquiries->count(),
            'team_invite_url' => $teamInviteUrl,
            'customer_landing_url' => $customerLandingUrl,
            'customer_signup_url' => $customerSignupUrl,
            'whatsapp_customer_url' => "https://wa.me/?text={$customerShareMsg}",
            'whatsapp_team_url' => "https://wa.me/?text={$teamShareMsg}",
            'telegram_customer_url' => 'https://t.me/share/url?url='.rawurlencode($customerLandingUrl).'&text='.rawurlencode("Explore verified plots at {$companyName} (Ref: {$associate->referral_code})"),
            'facebook_customer_url' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($customerLandingUrl),
            'twitter_customer_url' => 'https://twitter.com/intent/tweet?text='.$customerShareMsg,
        ];

        return [
            'associate' => $associate,
            'pan_masked' => $this->associateService->maskSensitive($associate->pan_encrypted, 4),
            'bank_masked' => $this->associateService->maskSensitive($associate->bank_account_encrypted, 4),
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
            'downlineTree' => $downlineTree,
            'referralStats' => $referralStats,
            'referredCustomers' => $referredCustomers,
            'referredInquiries' => $referredInquiries,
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
     * Build an expandable privacy-safe sponsor hierarchy tree rooted at the authenticated associate (A16).
     * Never loads or exposes downline email, mobile, PAN, bank account, or IFSC fields.
     *
     * @return array<string, mixed>
     */
    public function getSafeDownlineTree(Associate $root, ?CompanySettings $settings = null, int $maxDepth = 5): array
    {
        $nodesById = [];
        $childrenMap = [];
        $visited = [$root->id => true];
        $frontier = [$root->id];

        $rootVol = $this->volumeService->totalsForAssociate($root, $settings?->qualification_period);
        $nodesById[$root->id] = [
            'id' => $root->id,
            'associate_code' => $root->associate_code,
            'name' => $root->user?->name ?? 'You',
            'depth' => 0,
            'kyc_status' => $root->kyc_status->label(),
            'status' => $root->status,
            'self_business' => $rootVol['self_business'],
            'group_business' => $rootVol['group_business'],
            'joined_at' => ($root->activated_at ?? $root->created_at)?->format('d M Y') ?? '—',
        ];

        for ($depth = 1; $depth <= $maxDepth && $frontier !== []; $depth++) {
            $children = Associate::query()
                ->with('user:id,name')
                ->whereIn('sponsor_id', $frontier)
                ->orderBy('id')
                ->get(['id', 'user_id', 'associate_code', 'sponsor_id', 'kyc_status', 'status', 'activated_at', 'created_at']);

            $nextFrontier = [];
            foreach ($children as $child) {
                if (isset($visited[$child->id])) {
                    continue;
                }
                $visited[$child->id] = true;
                $nextFrontier[] = $child->id;

                $vol = $this->volumeService->totalsForAssociate($child, $settings?->qualification_period);

                $nodesById[$child->id] = [
                    'id' => $child->id,
                    'associate_code' => $child->associate_code,
                    'name' => $child->user?->name ?? 'Associate',
                    'depth' => $depth,
                    'kyc_status' => $child->kyc_status->label(),
                    'status' => $child->status,
                    'self_business' => $vol['self_business'],
                    'group_business' => $vol['group_business'],
                    'joined_at' => ($child->activated_at ?? $child->created_at)?->format('d M Y') ?? '—',
                ];

                $childrenMap[(int) $child->sponsor_id][] = $child->id;
            }

            $frontier = $nextFrontier;
        }

        $buildTree = function (int $nodeId) use (&$buildTree, &$nodesById, &$childrenMap): array {
            $childIds = $childrenMap[$nodeId] ?? [];
            $childNodes = [];
            $totalTeamCount = 0;

            foreach ($childIds as $childId) {
                $childTree = $buildTree($childId);
                $childNodes[] = $childTree;
                $totalTeamCount += 1 + $childTree['total_team_count'];
            }

            return [
                ...$nodesById[$nodeId],
                'direct_count' => count($childNodes),
                'total_team_count' => $totalTeamCount,
                'children' => $childNodes,
            ];
        };

        return $buildTree($root->id);
    }

    /**
     * List customers who signed up via this Associate's referral link with their booking activity.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function getReferredCustomersSummary(Associate $associate): Collection
    {
        $customers = User::query()
            ->where('referred_by_associate_id', $associate->id)
            ->latest()
            ->limit(30)
            ->get(['id', 'name', 'email', 'mobile', 'created_at']);

        return $customers->map(static function (User $customer): array {
            $leadIds = Lead::query()
                ->where(function ($q) use ($customer): void {
                    if ($customer->mobile) {
                        $q->where('normalized_mobile', $customer->mobile);
                    }
                    if ($customer->email) {
                        $q->orWhere('normalized_email', strtolower($customer->email));
                    }
                })
                ->pluck('id');

            $bookings = $leadIds->isNotEmpty()
                ? Booking::query()->whereIn('customer_lead_id', $leadIds)->get()
                : collect();

            $totalValue = $bookings->whereNull('cancelled_at')
                ->sum(static fn (Booking $b): float => $b->netPayablePrice());

            return [
                'id' => $customer->id,
                'name' => $customer->name,
                'mobile' => $customer->mobile,
                'email' => $customer->email,
                'joined_at' => $customer->created_at?->format('d M Y') ?? '—',
                'bookings_count' => $bookings->whereNull('cancelled_at')->count(),
                'purchase_value' => round((float) $totalValue, 2),
            ];
        });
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
