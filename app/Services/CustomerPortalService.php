<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\LandingInquiry;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\Project;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;
use Illuminate\Database\Eloquent\Collection;

class CustomerPortalService extends BaseService
{
    use NormalizesContact;

    /**
     * Build the Customer Portal payload: my plot bookings/payments + available plots for sale.
     *
     * @return array<string, mixed>
     */
    public function getDashboardPayload(User $customer, ?int $projectId = null, string $search = ''): array
    {
        $bookings = $this->getCustomerBookings($customer);

        $totalPurchaseValue = 0.0;
        $totalPaid = 0.0;
        $totalBalance = 0.0;

        foreach ($bookings as $booking) {
            if ($booking->cancelled_at !== null) {
                continue;
            }
            $net = $booking->netPayablePrice();
            $paid = (float) $booking->payments->sum('paid_amount');
            $totalPurchaseValue += $net;
            $totalPaid += $paid;
            $totalBalance += max(0.0, $net - $paid);
        }

        $plotQuery = Plot::query()
            ->with('project')
            ->where('status', PlotStatus::Available->value)
            ->where('is_subdivided_parent', false)
            ->whereHas('project', function ($query): void {
                $query->where('status', 'ACTIVE');
            });

        if ($projectId !== null && $projectId > 0) {
            $plotQuery->where('project_id', $projectId);
        }

        $trimmed = trim($search);
        if ($trimmed !== '') {
            $plotQuery->where(function ($query) use ($trimmed): void {
                $query->where('plot_number', 'like', "%{$trimmed}%")
                    ->orWhere('facing', 'like', "%{$trimmed}%")
                    ->orWhere('block_sector', 'like', "%{$trimmed}%")
                    ->orWhereHas('project', function ($pQuery) use ($trimmed): void {
                        $pQuery->where('name', 'like', "%{$trimmed}%")
                            ->orWhere('location', 'like', "%{$trimmed}%");
                    });
            });
        }

        $availablePlots = $plotQuery
            ->orderBy('project_id')
            ->orderBy('plot_number')
            ->get();

        $projects = Project::query()
            ->where('status', 'ACTIVE')
            ->orderBy('name')
            ->get(['id', 'name', 'location']);

        return [
            'customer' => $customer,
            'bookings' => $bookings,
            'summary' => [
                'bookings_count' => $bookings->whereNull('cancelled_at')->count(),
                'total_purchase_value' => round($totalPurchaseValue, 2),
                'total_paid' => round($totalPaid, 2),
                'total_balance' => round($totalBalance, 2),
                'available_plots_count' => $availablePlots->count(),
            ],
            'availablePlots' => $availablePlots,
            'projects' => $projects,
            'projectFilter' => $projectId,
            'search' => $search,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ];
    }

    /**
     * Authorize and return booking + itemized receipts for the customer's printable invoice.
     *
     * @return array<string, mixed>
     */
    public function getAuthorizedBookingInvoice(User $customer, Booking $booking): array
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only customers can access buyer invoices here.');
        }

        $booking->load(['lead', 'plot.project', 'payments.verifier', 'seller.user']);

        if (! $this->customerOwnsLead($customer, $booking->lead)) {
            throw new UnauthorizedActionException('You do not have permission to view another buyer\'s invoice.');
        }

        return [
            'customer' => $customer,
            'booking' => $booking,
            'settings' => CompanySettings::query()->latest('policy_version')->first(),
        ];
    }

    /**
     * Submit a plot visit / booking callback request on an available plot from the Customer Portal.
     */
    public function requestPlotCallback(User $customer, Plot $plot, ?string $notes = null): ServiceResult
    {
        if (! $customer->hasRole(UserRole::Customer)) {
            throw new UnauthorizedActionException('Only registered customers can request a plot callback here.');
        }

        if ($plot->status !== PlotStatus::Available || $plot->is_subdivided_parent) {
            throw new BusinessRuleException('This plot is no longer open for new booking inquiries.', 'PLOT_NOT_AVAILABLE');
        }

        $plot->loadMissing('project');

        $normalizedMobile = $this->normalizeMobile((string) $customer->mobile) ?? (string) $customer->mobile;
        $projectLabel = $plot->project?->name ?? 'Plotted Project';
        $areaLabel = $plot->project?->location ?? $projectLabel;

        $inquiry = LandingInquiry::query()->create([
            'full_name' => $customer->name,
            'mobile' => (string) $customer->mobile,
            'normalized_mobile' => $normalizedMobile,
            'preferred_area' => mb_substr($areaLabel, 0, 120),
            'plot_dimension' => mb_substr("{$plot->plot_number} • {$plot->area} {$plot->unit}", 0, 120),
            'inquiry_type' => 'PLOT_CALLBACK',
            'status' => 'NEW',
            'notes' => trim("Customer Portal Inquiry ({$customer->email}) for {$projectLabel} — Plot {$plot->plot_number}. ".($notes ?? '')),
        ]);

        $this->recordAudit(
            action: 'CUSTOMER_PLOT_INQUIRY',
            entityType: LandingInquiry::class,
            entityId: $inquiry->id,
            after: [
                'plot_id' => $plot->id,
                'plot_number' => $plot->plot_number,
                'customer_id' => $customer->id,
            ],
            reason: 'Customer requested booking / visit callback on available plot',
        );

        return $this->ok("Callback request sent for Plot {$plot->plot_number} ({$projectLabel}). Our advisory team will contact you shortly.", $inquiry, 201);
    }

    /**
     * @return Collection<int, Booking>
     */
    private function getCustomerBookings(User $customer): Collection
    {
        $normalizedMobile = $this->normalizeMobile((string) $customer->mobile);
        $normalizedEmail = $this->normalizeEmail((string) $customer->email);

        if ($normalizedMobile === null && $normalizedEmail === null) {
            return new Collection;
        }

        $leadIds = Lead::query()
            ->where(function ($query) use ($normalizedMobile, $normalizedEmail): void {
                if ($normalizedMobile !== null) {
                    $query->where('normalized_mobile', $normalizedMobile);
                }
                if ($normalizedEmail !== null) {
                    if ($normalizedMobile !== null) {
                        $query->orWhere('normalized_email', $normalizedEmail);
                    } else {
                        $query->where('normalized_email', $normalizedEmail);
                    }
                }
            })
            ->pluck('id');

        if ($leadIds->isEmpty()) {
            return new Collection;
        }

        return Booking::query()
            ->with(['lead', 'plot.project', 'payments', 'seller.user'])
            ->whereIn('customer_lead_id', $leadIds)
            ->latest()
            ->get();
    }

    private function customerOwnsLead(User $customer, ?Lead $lead): bool
    {
        if ($lead === null) {
            return false;
        }

        $custMobile = $this->normalizeMobile((string) $customer->mobile);
        $custEmail = $this->normalizeEmail((string) $customer->email);

        if ($custMobile !== null && $lead->normalized_mobile === $custMobile) {
            return true;
        }

        return $custEmail !== null && $lead->normalized_email === $custEmail;
    }
}
