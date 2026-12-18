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
use App\Models\Plot;
use App\Models\Project;
use App\Models\ProjectBlock;
use App\Models\SalePayment;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\ServiceResult;
use Illuminate\Support\Collection;

class AssociatePortalService extends BaseService
{
    public function __construct(
        private readonly LeadService $leadService,
        private readonly AssociateService $associateService,
    ) {}

    /**
     * Build the privacy-scoped Associate Portal dashboard & sub-tab payload.
     *
     * @return array<string, mixed>
     */
    public function getPortalPayload(Associate $associate, ?string $fromDate = null, ?string $toDate = null, ?string $search = null, ?int $projectId = null, ?int $blockId = null): array
    {
        $associate->loadMissing(['user']);
        $settings = CompanySettings::query()->latest('policy_version')->first();
        $defaultRate = (float) ($settings?->default_commission_rate ?? 5.0);
        $commissionRate = $associate->effectiveCommissionRate($defaultRate);

        $grossVerifiedPayments = (float) SalePayment::query()
            ->where('paid_amount', '>', 0)
            ->whereNotIn('verification_status', ['PENDING', 'REJECTED'])
            ->whereHas('booking', fn ($q) => $q->where('seller_associate_id', $associate->id)->whereNull('cancelled_at'))
            ->sum('paid_amount');

        $selfBusiness = round($grossVerifiedPayments, 2);

        $directIncome = (float) CommissionLedger::query()
            ->where('associate_id', $associate->id)
            ->where('income_type', IncomeType::Direct->value)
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

        $referredCustomers = $this->getReferredCustomersSummary($associate);
        $referredInquiries = LandingInquiry::query()
            ->where('referred_by_associate_id', $associate->id)
            ->latest()
            ->limit(30)
            ->get();

        $customerLandingUrl = route('landing', ['ref' => $associate->associate_code]);
        $customerSignupUrl = route('customer.register', ['ref' => $associate->associate_code]);
        $companyName = $settings?->company_name ?? config('app.name');

        $customerShareMsg = rawurlencode("Explore verified RERA plots at {$companyName}. Register or request a site visit using my advisor link: {$customerLandingUrl}");

        $referralStats = [
            'clicks' => (int) $associate->referral_clicks,
            'customers_joined_count' => $referredCustomers->count(),
            'inquiries_count' => $referredInquiries->count(),
            'customer_landing_url' => $customerLandingUrl,
            'customer_signup_url' => $customerSignupUrl,
            'whatsapp_customer_url' => "https://wa.me/?text={$customerShareMsg}",
            'telegram_customer_url' => 'https://t.me/share/url?url='.rawurlencode($customerLandingUrl).'&text='.rawurlencode("Explore verified plots at {$companyName} (Associate ID: {$associate->associate_code})"),
            'facebook_customer_url' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($customerLandingUrl),
            'twitter_customer_url' => 'https://twitter.com/intent/tweet?text='.$customerShareMsg,
        ];

        $searchTerm = trim((string) $search);
        $likeTerm = $searchTerm !== '' ? '%'.$searchTerm.'%' : null;

        $myPlotBookingsQuery = Booking::query()
            ->with(['plot.project', 'plot.block', 'plot.plcCharge', 'seller.user', 'payments', 'lead'])
            ->where('seller_associate_id', $associate->id)
            ->whereNull('cancelled_at');

        if ($fromDate !== null && $fromDate !== '') {
            $myPlotBookingsQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $myPlotBookingsQuery->whereDate('created_at', '<=', $toDate);
        }
        if ($likeTerm !== null) {
            $myPlotBookingsQuery->where(function ($q) use ($likeTerm): void {
                $q->where('booking_number', 'like', $likeTerm)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('name', 'like', $likeTerm))
                    ->orWhereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', $likeTerm)
                        ->orWhereHas('project', fn ($prq) => $prq->where('name', 'like', $likeTerm)));
            });
        }

        $myPlotBookings = $myPlotBookingsQuery->latest()->limit(60)->get();

        $availablePlotsQuery = Plot::query()
            ->with(['project', 'block', 'plcCharge'])
            ->where('status', 'AVAILABLE')
            ->where('is_subdivided_parent', false)
            ->whereHas('project', fn ($q) => $q->where('status', 'ACTIVE'));

        if ($likeTerm !== null) {
            $availablePlotsQuery->where(function ($q) use ($likeTerm): void {
                $q->where('plot_number', 'like', $likeTerm)
                    ->orWhere('facing', 'like', $likeTerm)
                    ->orWhereHas('project', fn ($pq) => $pq->where('name', 'like', $likeTerm))
                    ->orWhereHas('block', fn ($bq) => $bq->where('name', 'like', $likeTerm));
            });
        }

        $availablePlots = $availablePlotsQuery
            ->orderBy('project_id')
            ->orderByPlotNumberNatural()
            ->limit(60)
            ->get();

        $businessDateWiseQuery = SalePayment::query()
            ->with(['booking.seller.user', 'booking.lead', 'booking.plot'])
            ->where('paid_amount', '>', 0)
            ->whereNotIn('verification_status', ['PENDING', 'REJECTED'])
            ->whereHas('booking', fn ($q) => $q->where('seller_associate_id', $associate->id)->whereNull('cancelled_at'));

        if ($fromDate !== null && $fromDate !== '') {
            $businessDateWiseQuery->whereDate('paid_at', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $businessDateWiseQuery->whereDate('paid_at', '<=', $toDate);
        }
        if ($likeTerm !== null) {
            $businessDateWiseQuery->where(function ($q) use ($likeTerm): void {
                $q->where('payment_mode', 'like', $likeTerm)
                    ->orWhere('receipt_number', 'like', $likeTerm)
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', $likeTerm)
                        ->orWhereHas('lead', fn ($lq) => $lq->where('name', 'like', $likeTerm))
                        ->orWhereHas('seller', fn ($sq) => $sq->where('associate_code', 'like', $likeTerm)
                            ->orWhereHas('user', fn ($uq) => $uq->where('name', 'like', $likeTerm))));
            });
        }

        $businessDateWise = $businessDateWiseQuery
            ->orderByDesc('paid_at')
            ->limit(100)
            ->get();

        $emiPaymentsQuery = SalePayment::query()
            ->with(['booking.seller.user', 'booking.lead', 'booking.plot.project'])
            ->whereNotIn('verification_status', ['PENDING', 'REJECTED'])
            ->whereHas('booking', fn ($q) => $q->where('seller_associate_id', $associate->id)->whereNull('cancelled_at'));

        if ($fromDate !== null && $fromDate !== '') {
            $emiPaymentsQuery->whereDate('due_date', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $emiPaymentsQuery->whereDate('due_date', '<=', $toDate);
        }
        if ($likeTerm !== null) {
            $emiPaymentsQuery->where(function ($q) use ($likeTerm): void {
                $q->whereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', $likeTerm)
                    ->orWhereHas('lead', fn ($lq) => $lq->where('name', 'like', $likeTerm))
                    ->orWhereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', $likeTerm))
                    ->orWhereHas('seller', fn ($sq) => $sq->where('associate_code', 'like', $likeTerm)));
            });
        }

        $emiPayments = $emiPaymentsQuery
            ->orderBy('due_date')
            ->limit(100)
            ->get();

        $myLeadsQuery = Lead::query()
            ->with('interestedProject')
            ->where('owner_associate_id', $associate->id);

        if ($fromDate !== null && $fromDate !== '') {
            $myLeadsQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $myLeadsQuery->whereDate('created_at', '<=', $toDate);
        }
        if ($likeTerm !== null) {
            $myLeadsQuery->where(function ($q) use ($likeTerm): void {
                $q->where('name', 'like', $likeTerm)
                    ->orWhere('mobile', 'like', $likeTerm)
                    ->orWhere('city', 'like', $likeTerm)
                    ->orWhere('status', 'like', $likeTerm);
            });
        }

        $commissionEntriesQuery = CommissionLedger::query()
            ->with(['booking.plot'])
            ->where('associate_id', $associate->id);

        if ($fromDate !== null && $fromDate !== '') {
            $commissionEntriesQuery->whereDate('created_at', '>=', $fromDate);
        }
        if ($toDate !== null && $toDate !== '') {
            $commissionEntriesQuery->whereDate('created_at', '<=', $toDate);
        }
        if ($likeTerm !== null) {
            $commissionEntriesQuery->where(function ($q) use ($likeTerm): void {
                $q->where('income_type', 'like', $likeTerm)
                    ->orWhere('status', 'like', $likeTerm)
                    ->orWhereHas('booking', fn ($bq) => $bq->where('booking_number', 'like', $likeTerm)
                        ->orWhereHas('plot', fn ($pq) => $pq->where('plot_number', 'like', $likeTerm)));
            });
        }

        $payoutLinesQuery = PayoutLine::query()
            ->with('batch')
            ->where('associate_id', $associate->id);

        if ($fromDate !== null && $fromDate !== '') {
            $payoutLinesQuery->whereHas('batch', fn ($bq) => $bq->whereDate('period_end', '>=', $fromDate));
        }
        if ($toDate !== null && $toDate !== '') {
            $payoutLinesQuery->whereHas('batch', fn ($bq) => $bq->whereDate('period_end', '<=', $toDate));
        }
        if ($likeTerm !== null) {
            $payoutLinesQuery->where(function ($q) use ($likeTerm): void {
                $q->where('paid_status', 'like', $likeTerm)
                    ->orWhere('bank_reference', 'like', $likeTerm)
                    ->orWhere('remarks', 'like', $likeTerm)
                    ->orWhereHas('batch', fn ($bq) => $bq->where('batch_code', 'like', $likeTerm));
            });
        }

        return [
            'associate' => $associate,
            'pan_masked' => $this->associateService->maskSensitive($associate->pan_encrypted, 4),
            'bank_masked' => $this->associateService->maskSensitive($associate->bank_account_encrypted, 4),
            'settings' => $settings,
            'commissionRate' => $commissionRate,
            'selfBusiness' => $selfBusiness,
            'directIncome' => round($directIncome, 2),
            'paidTotal' => round($paidTotal, 2),
            'pendingCommission' => round($pendingCommission, 2),
            'referralStats' => $referralStats,
            'referredCustomers' => $referredCustomers,
            'referredInquiries' => $referredInquiries,
            'myLeads' => $myLeadsQuery->latest()->limit(50)->get(),
            'myVisits' => SiteVisit::query()->with(['lead', 'project'])->where('assigned_associate_id', $associate->id)->latest('scheduled_at')->limit(20)->get(),
            'myBookings' => Booking::query()->with(['lead', 'plot.project'])->where('seller_associate_id', $associate->id)->latest()->limit(30)->get(),
            'myPlotBookings' => $myPlotBookings,
            'availablePlots' => $availablePlots,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
            'search' => $searchTerm,
            'businessDateWise' => $businessDateWise,
            'emiPayments' => $emiPayments,
            'commissionEntries' => $commissionEntriesQuery->latest()->limit(60)->get(),
            'payoutLines' => $payoutLinesQuery->latest()->limit(40)->get(),
            'announcements' => Announcement::query()->where('is_active', true)->orderByDesc('is_pinned')->latest('published_at')->limit(15)->get(),
            'tickets' => $associate->supportTickets()->latest()->limit(20)->get(),
            'activeProjects' => Project::query()->where('status', 'ACTIVE')->orderBy('name')->get(),
            ...$this->buildVisualAvailabilityPayload($projectId, $blockId),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildVisualAvailabilityPayload(?int $projectId, ?int $blockId): array
    {
        $visualProjects = Project::query()->where('status', 'ACTIVE')->with('blocks')->orderBy('name')->get();
        $selectedVisualProjectId = $projectId ?: ($visualProjects->first()?->id ?? 0);
        $selectedVisualProject = $selectedVisualProjectId > 0
            ? $visualProjects->firstWhere('id', $selectedVisualProjectId)
            : null;

        $visualPlots = collect();
        if ($selectedVisualProject !== null) {
            ProjectBlock::relinkOrphanPlots($selectedVisualProject->id);

            $visualPlots = Plot::query()
                ->with(['block', 'plcCharge'])
                ->where('project_id', $selectedVisualProject->id)
                ->where('is_subdivided_parent', false)
                ->when($blockId && $blockId > 0, fn ($q) => $q->where('project_block_id', $blockId))
                ->orderBy('block_sector')
                ->orderByPlotNumberNatural()
                ->get();
        }

        return [
            'visualProjects' => $visualProjects,
            'selectedVisualProject' => $selectedVisualProject,
            'selectedVisualProjectId' => $selectedVisualProjectId,
            'selectedVisualBlockId' => $blockId ?? 0,
            'visualPlots' => $visualPlots,
        ];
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
