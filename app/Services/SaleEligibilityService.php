<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SaleEligibilityService extends BaseService
{
    /**
     * Evaluate whether a booking meets all configured sale eligibility conditions (A06).
     * Lead, site visit, or booking alone must keep eligible_at = null.
     */
    public function evaluate(Booking $booking): Booking
    {
        $booking->refresh();

        if ($booking->cancelled_at !== null || in_array($booking->status, [PlotStatus::Cancelled, PlotStatus::Refunded], true)) {
            if ($booking->eligible_at !== null) {
                $booking->update(['eligible_at' => null]);
            }

            return $booking;
        }

        $settings = CompanySettings::query()->latest('policy_version')->first();
        $rules = $settings?->sale_eligibility_rule ?? [
            'require_sale_verified' => true,
            'require_full_payment' => true,
            'require_registry' => false,
            'require_cleared_brokerage' => true,
        ];

        $saleVerified = ! ($rules['require_sale_verified'] ?? true) || $booking->sale_verified_at !== null;
        $fullPaymentMet = ! ($rules['require_full_payment'] ?? true)
            || ($booking->totalPaidAmount() >= $booking->netPayablePrice() && $booking->netPayablePrice() > 0);
        $registryMet = ! ($rules['require_registry'] ?? false) || $booking->registry_status === 'VERIFIED';
        $brokerageMet = ! ($rules['require_cleared_brokerage'] ?? true) || $booking->totalClearedBrokerage() > 0;

        if ($saleVerified && $fullPaymentMet && $registryMet && $brokerageMet) {
            if ($booking->eligible_at === null) {
                $booking->update(['eligible_at' => now()]);

                $this->recordAudit(
                    action: 'SALE_BECAME_COMMISSION_ELIGIBLE',
                    entityType: Booking::class,
                    entityId: $booking->id,
                    after: [
                        'booking_number' => $booking->booking_number,
                        'total_paid' => $booking->totalPaidAmount(),
                        'cleared_brokerage' => $booking->totalClearedBrokerage(),
                        'registry_status' => $booking->registry_status,
                    ],
                );

                $freshBooking = $booking->fresh();
                $authUser = Auth::user();
                $commissionActor = ($authUser instanceof User && $authUser->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin))
                    ? $authUser
                    : User::query()->where('role', UserRole::SuperAdmin->value)->first();

                if ($freshBooking !== null && $commissionActor !== null) {
                    app(CommissionEngineService::class)->generateForBooking($commissionActor, $freshBooking);
                }
            }
        } elseif ($booking->eligible_at !== null) {
            $booking->update(['eligible_at' => null]);
        }

        return $booking->fresh();
    }
}
