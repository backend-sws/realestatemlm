<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\QualificationPeriod;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\User;
use App\Support\ServiceResult;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

class BusinessVolumeService extends BaseService
{
    /**
     * Resolve start/end timestamps and canonical period key for the active qualification window.
     *
     * @return array{start: ?Carbon, end: ?Carbon, key: string}
     */
    public function periodWindow(?QualificationPeriod $period = null, ?CarbonInterface $referenceDate = null): array
    {
        $resolvedPeriod = $period ?? QualificationPeriod::Lifetime;
        $ref = $referenceDate !== null ? Carbon::instance($referenceDate) : now();

        if ($resolvedPeriod === QualificationPeriod::Lifetime) {
            return ['start' => null, 'end' => null, 'key' => 'LIFETIME'];
        }

        if ($resolvedPeriod === QualificationPeriod::CalendarYear) {
            return [
                'start' => $ref->copy()->startOfYear(),
                'end' => $ref->copy()->endOfYear(),
                'key' => 'CY-'.$ref->year,
            ];
        }

        if ($resolvedPeriod === QualificationPeriod::FinancialYear) {
            $fyStartYear = $ref->month >= 4 ? $ref->year : $ref->year - 1;
            $start = Carbon::create($fyStartYear, 4, 1, 0, 0, 0, $ref->timezone);

            return [
                'start' => $start,
                'end' => $start->copy()->addYear()->subSecond(),
                'key' => 'FY-'.$fyStartYear.'-'.substr((string) ($fyStartYear + 1), -2),
            ];
        }

        return [
            'start' => $ref->copy()->subMonths(12),
            'end' => $ref->copy(),
            'key' => 'ROLLING-12M',
        ];
    }

    /**
     * Calculate an associate's net Self Business & Group Business within the configured period.
     * Own sales are strictly excluded from Group Business.
     *
     * @return array{self_business: float, group_business: float}
     */
    public function totalsForAssociate(
        Associate $associate,
        ?QualificationPeriod $period = null,
        ?CarbonInterface $asOf = null,
    ): array {
        $window = $this->periodWindow($period, $asOf);

        $query = AssociateBusinessLedger::query()
            ->where('associate_id', $associate->id);

        if ($window['start'] !== null) {
            $query->where('created_at', '>=', $window['start']);
        }

        if ($window['end'] !== null && $asOf === null) {
            $query->where('created_at', '<=', $window['end']);
        }

        if ($asOf !== null) {
            $query->where('created_at', '<=', $asOf);
        }

        $row = $query->selectRaw('COALESCE(SUM(self_business_delta), 0) as self_total, COALESCE(SUM(group_business_delta), 0) as group_total')
            ->first();

        return [
            'self_business' => max(0.0, round((float) ($row?->self_total ?? 0), 2)),
            'group_business' => max(0.0, round((float) ($row?->group_total ?? 0), 2)),
        ];
    }

    /**
     * Credit Self Business to seller and Group Business up the sponsor chain for a verified booking.
     * Strictly idempotent per booking.
     */
    public function creditSaleVolume(User $actor, Booking $booking): ServiceResult
    {
        if (! $actor->canAccess('module.accounts.create') && ! $actor->canAccess('module.bookings.approve')) {
            throw new UnauthorizedActionException('You do not have permission to credit business volume.');
        }

        return $this->runInTransaction(function () use ($actor, $booking): ServiceResult {
            $locked = Booking::query()->with('seller')->lockForUpdate()->findOrFail($booking->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cancelled bookings cannot receive business volume credit.', 'BOOKING_CANCELLED');
            }

            if (! $locked->isCommissionEligible() && $locked->sale_verified_at === null && $locked->totalVerifiedPaidAmount() <= 0) {
                throw new BusinessRuleException('Customer payment must be recorded before crediting business volume.', 'SALE_NOT_VERIFIED');
            }

            $totalPaid = round($locked->totalVerifiedPaidAmount(), 2);
            $alreadyCredited = round((float) AssociateBusinessLedger::query()
                ->where('booking_id', $locked->id)
                ->where('associate_id', $locked->seller_associate_id)
                ->where('entry_type', 'CREDIT')
                ->sum('self_business_delta'), 2);

            $volumeAmount = round($totalPaid - $alreadyCredited, 2);
            if ($volumeAmount <= 0.0) {
                return $this->ok("Business volume already up-to-date for {$locked->booking_number}.");
            }

            $settings = CompanySettings::query()->latest('policy_version')->first();
            $window = $this->periodWindow($settings?->qualification_period);

            $seller = Associate::query()->with('sponsor')->findOrFail($locked->seller_associate_id);

            // Credit seller's Self Business only (own sales excluded from Group Business)
            $sellerLedger = AssociateBusinessLedger::query()
                ->where('associate_id', $seller->id)
                ->where('booking_id', $locked->id)
                ->where('entry_type', 'CREDIT')
                ->first();

            if ($sellerLedger !== null) {
                $sellerLedger->increment('self_business_delta', $volumeAmount);
            } else {
                AssociateBusinessLedger::query()->create([
                    'associate_id' => $seller->id,
                    'booking_id' => $locked->id,
                    'self_business_delta' => $volumeAmount,
                    'group_business_delta' => 0.00,
                    'period_key' => $window['key'],
                    'entry_type' => 'CREDIT',
                    'notes' => "Direct sale {$locked->booking_number}",
                    'created_by' => $actor->id,
                ]);
            }

            // Walk upline sponsor chain with cycle protection
            $visited = [$seller->id => true];
            $current = $seller->sponsor_id ? Associate::query()->find($seller->sponsor_id) : null;
            $uplineCount = 0;

            while ($current !== null) {
                if (isset($visited[$current->id])) {
                    break;
                }
                $visited[$current->id] = true;

                $uplineLedger = AssociateBusinessLedger::query()
                    ->where('associate_id', $current->id)
                    ->where('booking_id', $locked->id)
                    ->where('entry_type', 'CREDIT')
                    ->first();

                if ($uplineLedger !== null) {
                    $uplineLedger->increment('group_business_delta', $volumeAmount);
                } else {
                    AssociateBusinessLedger::query()->create([
                        'associate_id' => $current->id,
                        'booking_id' => $locked->id,
                        'self_business_delta' => 0.00,
                        'group_business_delta' => $volumeAmount,
                        'period_key' => $window['key'],
                        'entry_type' => 'CREDIT',
                        'notes' => "Downline sale {$locked->booking_number} by {$seller->associate_code}",
                        'created_by' => $actor->id,
                    ]);
                }

                $uplineCount++;
                $current = $current->sponsor_id ? Associate::query()->find($current->sponsor_id) : null;
            }

            $this->recordAudit(
                action: 'BUSINESS_VOLUME_CREDITED',
                entityType: Booking::class,
                entityId: $locked->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'volume_amount' => $volumeAmount,
                    'seller' => $seller->associate_code,
                    'uplines_credited' => $uplineCount,
                    'period_key' => $window['key'],
                ],
                reason: "Credited by {$actor->name}",
            );

            return $this->ok('Credited ₹'.number_format($volumeAmount)." business volume across seller + {$uplineCount} upline(s).");
        });
    }
}
