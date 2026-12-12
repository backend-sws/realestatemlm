<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\KycStatus;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\LandingInquiry;
use App\Models\Plot;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminDashboardService extends BaseService
{
    /**
     * Compile executive KPI counts, financial metrics, chart series, and recent records.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(User $viewer): array
    {
        $settings = CompanySettings::query()->latest('policy_version')->first();

        $totalAssociates = Associate::query()->count();
        $activeAssociates = Associate::query()->where('status', 'ACTIVE')->count();
        $pendingKyc = Associate::query()->where('kyc_status', KycStatus::Pending->value)->count();
        $verifiedKyc = Associate::query()->where('kyc_status', KycStatus::Verified->value)->count();
        $totalCustomers = User::query()->where('role', UserRole::Customer->value)->count();

        $projectsCount = Schema::hasTable('projects') ? (int) DB::table('projects')->count() : 0;

        $plotBaseQuery = Schema::hasTable('plots')
            ? Plot::query()->where('is_subdivided_parent', false)
            : null;

        $plotsCount = $plotBaseQuery ? (clone $plotBaseQuery)->count() : 0;
        $availablePlotsCount = $plotBaseQuery ? (clone $plotBaseQuery)->where('status', PlotStatus::Available->value)->count() : 0;
        $heldPlotsCount = $plotBaseQuery ? (clone $plotBaseQuery)->where('status', PlotStatus::Held->value)->count() : 0;
        $bookedPlotsCount = $plotBaseQuery ? (clone $plotBaseQuery)->whereIn('status', [
            PlotStatus::Booked->value,
            PlotStatus::PartiallyPaid->value,
            PlotStatus::FullyPaid->value,
            PlotStatus::RegistryPending->value,
        ])->count() : 0;
        $soldPlotsCount = $plotBaseQuery ? (clone $plotBaseQuery)->where('status', PlotStatus::SoldRegistered->value)->count() : 0;

        $leadsCount = Schema::hasTable('leads') ? (int) DB::table('leads')->count() : 0;
        $scheduledVisitsCount = Schema::hasTable('site_visits') ? (int) DB::table('site_visits')->count() : 0;
        $openInquiriesCount = Schema::hasTable('landing_inquiries')
            ? LandingInquiry::query()->where('status', 'NEW')->count()
            : 0;

        $bookingsCount = Schema::hasTable('bookings')
            ? Booking::query()->whereNull('cancelled_at')->count()
            : 0;
        $installmentBookingsCount = Schema::hasTable('bookings')
            ? Booking::query()->whereNull('cancelled_at')->whereIn('status', [PlotStatus::Booked->value, PlotStatus::PartiallyPaid->value])->count()
            : 0;
        $fullPaymentBookingsCount = Schema::hasTable('bookings')
            ? Booking::query()->whereNull('cancelled_at')->whereIn('status', [PlotStatus::FullyPaid->value, PlotStatus::RegistryPending->value, PlotStatus::SoldRegistered->value])->count()
            : 0;
        $totalTds = Schema::hasTable('payout_lines')
            ? (float) DB::table('payout_lines')->sum('tds_amount')
            : 0.0;
        $totalEmployees = User::query()->whereIn('role', [
            UserRole::SuperAdmin->value,
            UserRole::ProjectManager->value,
            UserRole::SalesAdmin->value,
            UserRole::FinanceAdmin->value,
            UserRole::Auditor->value,
        ])->count();
        $eligibleBookingsCount = Schema::hasTable('bookings')
            ? Booking::query()->whereNotNull('eligible_at')->whereNull('cancelled_at')->count()
            : 0;

        $totalBookingValue = Schema::hasTable('bookings')
            ? (float) DB::table('bookings')
                ->whereNull('cancelled_at')
                ->selectRaw('COALESCE(SUM(GREATEST(agreed_price - discount_amount, 0)), 0) as total')
                ->value('total')
            : 0.0;

        $grossPaymentsCollected = Schema::hasTable('sale_payments')
            ? (float) DB::table('sale_payments')
                ->whereNotIn('verification_status', ['PENDING', 'REJECTED'])
                ->sum('paid_amount')
            : 0.0;

        $totalBookingRefunds = Schema::hasTable('bookings')
            ? (float) DB::table('bookings')
                ->whereNotNull('cancelled_at')
                ->sum('refund_amount')
            : 0.0;

        $totalRevenueCollected = max(0.0, round($grossPaymentsCollected - $totalBookingRefunds, 2));

        $totalClearedBrokerage = Schema::hasTable('brokerage_receipts')
            ? (float) DB::table('brokerage_receipts')
                ->join('bookings', 'bookings.id', '=', 'brokerage_receipts.booking_id')
                ->whereNull('bookings.cancelled_at')
                ->whereNotNull('brokerage_receipts.cleared_date')
                ->sum('brokerage_receipts.commissionable_brokerage')
            : 0.0;

        $totalCommission = Schema::hasTable('commission_ledgers')
            ? (float) DB::table('commission_ledgers')
                ->where('status', '!=', 'CANCELLED')
                ->sum('amount')
            : 0.0;

        $approvedPaidCommission = Schema::hasTable('commission_ledgers')
            ? (float) DB::table('commission_ledgers')
                ->whereIn('status', ['APPROVED', 'PAID'])
                ->sum('amount')
            : 0.0;

        $pendingCommission = Schema::hasTable('commission_ledgers')
            ? (float) DB::table('commission_ledgers')
                ->whereIn('status', ['PENDING', 'ELIGIBLE'])
                ->sum('amount')
            : 0.0;

        $netCompanyProfit = round($totalRevenueCollected - $totalCommission, 2);

        $pendingPayoutBatches = Schema::hasTable('payout_batches')
            ? (int) DB::table('payout_batches')->where('status', '!=', 'RELEASED')->count()
            : 0;

        $pendingBookingPaymentsCount = 0;
        $pendingBookingBalanceTotal = 0.0;
        if (Schema::hasTable('bookings')) {
            $activeBookingsForDue = Booking::query()
                ->whereNull('cancelled_at')
                ->withSum(['payments as verified_paid_sum' => fn ($q) => $q->whereNotIn('verification_status', ['PENDING', 'REJECTED'])], 'paid_amount')
                ->get(['id', 'agreed_price', 'discount_amount']);

            foreach ($activeBookingsForDue as $b) {
                $due = max(0.0, $b->netPayablePrice() - (float) ($b->verified_paid_sum ?? 0));
                if ($due > 0.01) {
                    $pendingBookingPaymentsCount++;
                    $pendingBookingBalanceTotal += $due;
                }
            }
        }

        $pendingPayoutAssociatesCount = 0;
        $pendingPayoutAmount = 0.0;
        if (Schema::hasTable('commission_ledgers')) {
            $unpaidRows = DB::table('commission_ledgers')
                ->whereIn('status', ['PENDING', 'ELIGIBLE', 'APPROVED'])
                ->whereNull('payout_batch_id')
                ->selectRaw('COUNT(DISTINCT associate_id) as assoc_count, COALESCE(SUM(amount), 0) as total_amount')
                ->first();
            $pendingPayoutAssociatesCount = (int) ($unpaidRows->assoc_count ?? 0);
            $pendingPayoutAmount = round((float) ($unpaidRows->total_amount ?? 0), 2);
        }

        $recentAssociates = Associate::query()
            ->with(['user', 'sponsor.user'])
            ->latest()
            ->limit(6)
            ->get();

        $recentBookings = Schema::hasTable('bookings')
            ? Booking::query()
                ->with(['lead', 'plot.project', 'seller.user'])
                ->whereNull('cancelled_at')
                ->latest()
                ->limit(6)
                ->get()
            : collect();

        $monthlySeries = $this->buildMonthlyChartSeries();

        $moduleAccess = PermissionService::moduleAccessFor($viewer);

        return [
            'viewer' => $viewer,
            'settings' => $settings,
            'configurationStatus' => $settings?->configurationStatus() ?? 'NEEDS_CONFIGURATION',
            'stats' => [
                'total_projects' => $projectsCount,
                'total_plots' => $plotsCount,
                'available_plots' => $availablePlotsCount,
                'held_plots' => $heldPlotsCount,
                'booked_plots' => $bookedPlotsCount,
                'sold_plots' => $soldPlotsCount,
                'total_associates' => $totalAssociates,
                'active_associates' => $activeAssociates,
                'pending_kyc' => $pendingKyc,
                'verified_kyc' => $verifiedKyc,
                'total_customers' => $totalCustomers,
                'total_leads' => $leadsCount,
                'scheduled_visits' => $scheduledVisitsCount,
                'open_inquiries' => $openInquiriesCount,
                'total_bookings' => $bookingsCount,
                'installment_bookings' => $installmentBookingsCount,
                'full_payment_bookings' => $fullPaymentBookingsCount,
                'total_tds' => round($totalTds, 2),
                'total_employees' => $totalEmployees,
                'eligible_bookings' => $eligibleBookingsCount,
                'total_booking_value' => round($totalBookingValue, 2),
                'total_revenue_collected' => round($totalRevenueCollected, 2),
                'total_cleared_brokerage' => round($totalClearedBrokerage, 2),
                'total_commission' => round($totalCommission, 2),
                'approved_paid_commission' => round($approvedPaidCommission, 2),
                'pending_commission' => round($pendingCommission, 2),
                'pending_booking_payments_count' => $pendingBookingPaymentsCount,
                'pending_booking_balance_total' => round($pendingBookingBalanceTotal, 2),
                'pending_payout_associates_count' => $pendingPayoutAssociatesCount,
                'pending_payout_amount' => $pendingPayoutAmount,
                'net_company_profit' => $netCompanyProfit,
                'pending_payout_batches' => $pendingPayoutBatches,
            ],
            'monthlySeries' => $monthlySeries,
            'recentAssociates' => $recentAssociates,
            'recentBookings' => $recentBookings,
            'moduleAccess' => $moduleAccess,
        ];
    }

    /**
     * Build a 6-month series of Collections, Brokerage, Commission, and Net Profit.
     *
     * @return array<int, array{label: string, revenue: float, brokerage: float, commission: float, profit: float}>
     */
    private function buildMonthlyChartSeries(): array
    {
        $series = [];
        $now = Carbon::now()->startOfMonth();

        for ($i = 5; $i >= 0; $i--) {
            $monthStart = $now->copy()->subMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();

            $grossRevenue = Schema::hasTable('sale_payments')
                ? (float) DB::table('sale_payments')
                    ->whereNotIn('verification_status', ['PENDING', 'REJECTED'])
                    ->whereBetween('paid_at', [$monthStart->toDateTimeString(), $monthEnd->toDateTimeString()])
                    ->sum('paid_amount')
                : 0.0;

            $monthRefunds = Schema::hasTable('bookings')
                ? (float) DB::table('bookings')
                    ->whereNotNull('cancelled_at')
                    ->whereBetween('cancelled_at', [$monthStart->toDateTimeString(), $monthEnd->toDateTimeString()])
                    ->sum('refund_amount')
                : 0.0;

            $revenue = max(0.0, $grossRevenue - $monthRefunds);

            $brokerage = Schema::hasTable('brokerage_receipts')
                ? (float) DB::table('brokerage_receipts')
                    ->join('bookings', 'bookings.id', '=', 'brokerage_receipts.booking_id')
                    ->whereNull('bookings.cancelled_at')
                    ->whereBetween('brokerage_receipts.cleared_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
                    ->sum('brokerage_receipts.commissionable_brokerage')
                : 0.0;

            $commission = Schema::hasTable('commission_ledgers')
                ? (float) DB::table('commission_ledgers')
                    ->where('status', '!=', 'CANCELLED')
                    ->whereBetween('created_at', [$monthStart->toDateTimeString(), $monthEnd->toDateTimeString()])
                    ->sum('amount')
                : 0.0;

            $series[] = [
                'label' => $monthStart->format('M Y'),
                'revenue' => round($revenue, 2),
                'brokerage' => round($brokerage, 2),
                'commission' => round($commission, 2),
                'profit' => round($revenue - $commission, 2),
            ];
        }

        return $series;
    }
}
