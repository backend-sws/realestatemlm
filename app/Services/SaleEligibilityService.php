<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\CommissionLedger;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SaleEligibilityService extends BaseService
{
    /**
     * Evaluate whether a booking has paid customer amounts eligible for rank-slab commission.
     * As customer pays installments, each newly paid amount automatically triggers commission & volume.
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

        $totalPaid = round($booking->totalVerifiedPaidAmount(), 2);

        if ($totalPaid > 0.0) {
            if ($booking->eligible_at === null) {
                $booking->update(['eligible_at' => now()]);

                $this->recordAudit(
                    action: 'SALE_BECAME_COMMISSION_ELIGIBLE',
                    entityType: Booking::class,
                    entityId: $booking->id,
                    after: [
                        'booking_number' => $booking->booking_number,
                        'total_paid' => $totalPaid,
                        'registry_status' => $booking->registry_status,
                    ],
                );
            }

            $alreadyCommissioned = round((float) CommissionLedger::query()
                ->where('booking_id', $booking->id)
                ->where('income_type', IncomeType::Direct->value)
                ->where('status', '!=', CommissionStatus::Reversed->value)
                ->sum('commission_base'), 2);

            if ($totalPaid > $alreadyCommissioned) {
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
