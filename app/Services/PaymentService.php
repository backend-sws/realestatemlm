<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Booking;
use App\Models\SalePayment;
use App\Models\User;
use App\Support\ServiceResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class PaymentService extends BaseService
{
    public function __construct(
        private readonly SaleEligibilityService $eligibilityService,
    ) {}

    /**
     * Record an installment payment against a booking and update plot/booking payment status.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(User $actor, Booking $booking, array $data, ?UploadedFile $paymentSlip = null, bool $requireVerification = false): ServiceResult
    {
        if (! $actor->canAccess('module.bookings.create') && ! $actor->canAccess('module.bookings.edit')) {
            throw new UnauthorizedActionException('You do not have permission to record customer payments.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $data, $paymentSlip, $requireVerification): ServiceResult {
            $locked = Booking::query()->with('plot')->lockForUpdate()->findOrFail($booking->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cannot record payments on a cancelled booking.', 'BOOKING_CANCELLED');
            }

            $nextInstallment = ((int) $locked->payments()->max('installment_no')) + 1;
            $paidAmount = (float) $data['paid_amount'];

            $slipPath = $paymentSlip !== null
                ? Storage::disk('local')->putFile("payment-slips/{$locked->id}", $paymentSlip)
                : null;

            $isPending = $requireVerification;

            $payment = SalePayment::query()->create([
                'booking_id' => $locked->id,
                'installment_no' => $nextInstallment,
                'due_date' => $data['due_date'] ?? now()->toDateString(),
                'due_amount' => $data['due_amount'] ?? $paidAmount,
                'paid_amount' => $paidAmount,
                'payment_mode' => $data['payment_mode'],
                'bank_name' => $data['bank_name'] ?? null,
                'bank_reference' => $data['bank_reference'] ?? null,
                'receipt_number' => app(IdFormatService::class)->generate(
                    'receipt',
                    fn (string $code): bool => SalePayment::query()->where('receipt_number', $code)->exists(),
                ),
                'payment_slip_path' => $slipPath,
                'paid_at' => $data['paid_at'] ?? now(),
                'verified_by' => $isPending ? null : $actor->id,
                'verification_status' => $isPending ? 'PENDING' : 'VERIFIED',
                'verified_at' => $isPending ? null : now(),
            ]);

            if ($isPending) {
                $this->syncBookingStatusFromRecordedPayments($locked);

                $this->recordAudit(
                    action: 'SALE_PAYMENT_SUBMITTED',
                    entityType: SalePayment::class,
                    entityId: $payment->id,
                    after: [
                        'booking_number' => $locked->booking_number,
                        'receipt_number' => $payment->receipt_number,
                        'paid_amount' => $paidAmount,
                        'bank_name' => $payment->bank_name,
                        'verification_status' => 'PENDING',
                    ],
                );

                return $this->ok("Payment {$payment->receipt_number} (₹".number_format($paidAmount, 2).') recorded as PENDING. Super Admin verification required to generate commission.', $payment, 201);
            }

            $this->syncBookingAfterVerifiedPayment($locked);

            $this->recordAudit(
                action: 'SALE_PAYMENT_RECORDED',
                entityType: SalePayment::class,
                entityId: $payment->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'receipt_number' => $payment->receipt_number,
                    'paid_amount' => $paidAmount,
                    'total_paid' => $locked->totalPaidAmount(),
                ],
            );

            return $this->ok("Payment receipt {$payment->receipt_number} recorded (₹".number_format($paidAmount, 2).').', $payment, 201);
        });
    }

    public function verifyPayment(User $actor, Booking $booking, SalePayment $payment): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin can verify pending payments.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $payment): ServiceResult {
            $locked = Booking::query()->with('plot')->lockForUpdate()->findOrFail($booking->id);
            $lockedPayment = SalePayment::query()->where('booking_id', $locked->id)->lockForUpdate()->findOrFail($payment->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cannot verify payments on a cancelled booking.', 'BOOKING_CANCELLED');
            }

            if ($lockedPayment->verification_status === 'VERIFIED') {
                return $this->ok("Payment {$lockedPayment->receipt_number} is already verified.", $lockedPayment);
            }

            $lockedPayment->update([
                'verification_status' => 'VERIFIED',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->syncBookingAfterVerifiedPayment($locked);

            $this->recordAudit(
                action: 'SALE_PAYMENT_VERIFIED',
                entityType: SalePayment::class,
                entityId: $lockedPayment->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'receipt_number' => $lockedPayment->receipt_number,
                    'paid_amount' => (float) $lockedPayment->paid_amount,
                    'total_paid' => $locked->totalPaidAmount(),
                ],
            );

            return $this->ok("Payment {$lockedPayment->receipt_number} verified (₹".number_format((float) $lockedPayment->paid_amount, 2).'). Booking & commissions updated.', $lockedPayment);
        });
    }

    public function rejectPayment(User $actor, Booking $booking, SalePayment $payment, string $reason): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin can reject pending payments.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $payment, $reason): ServiceResult {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);
            $lockedPayment = SalePayment::query()->where('booking_id', $locked->id)->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->verification_status === 'VERIFIED') {
                throw new BusinessRuleException('Already verified payments cannot be rejected.', 'ALREADY_VERIFIED');
            }

            $lockedPayment->update([
                'verification_status' => 'REJECTED',
                'verified_by' => $actor->id,
                'verified_at' => now(),
            ]);

            $this->syncBookingStatusFromRecordedPayments($locked);

            $this->recordAudit(
                action: 'SALE_PAYMENT_REJECTED',
                entityType: SalePayment::class,
                entityId: $lockedPayment->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'receipt_number' => $lockedPayment->receipt_number,
                    'paid_amount' => (float) $lockedPayment->paid_amount,
                ],
                reason: $reason,
            );

            return $this->ok("Payment {$lockedPayment->receipt_number} marked as REJECTED.", $lockedPayment);
        });
    }

    private function syncBookingStatusFromRecordedPayments(Booking $locked): void
    {
        $recordedPaid = $locked->totalPaidAmount();
        $verifiedPaid = $locked->totalVerifiedPaidAmount();
        $netPayable = $locked->netPayablePrice();

        if ($verifiedPaid >= $netPayable && $netPayable > 0 && $locked->registry_status === 'VERIFIED' && $locked->sale_verified_at !== null) {
            $targetStatus = PlotStatus::SoldRegistered;
        } elseif ($recordedPaid >= $netPayable && $netPayable > 0) {
            $targetStatus = PlotStatus::FullyPaid;
        } elseif ($recordedPaid > 0) {
            $targetStatus = PlotStatus::PartiallyPaid;
        } else {
            $targetStatus = PlotStatus::Booked;
        }

        $locked->update(['status' => $targetStatus]);
        if ($locked->plot !== null) {
            $locked->plot->update(['status' => $targetStatus]);
        }
    }

    private function syncBookingAfterVerifiedPayment(Booking $locked): void
    {
        $verifiedPaid = $locked->totalVerifiedPaidAmount();
        $recordedPaid = $locked->totalPaidAmount();
        $netPayable = $locked->netPayablePrice();

        if ($verifiedPaid >= $netPayable && $netPayable > 0) {
            $targetStatus = $locked->registry_status === 'VERIFIED' && $locked->sale_verified_at !== null
                ? PlotStatus::SoldRegistered
                : PlotStatus::FullyPaid;
        } elseif ($recordedPaid >= $netPayable && $netPayable > 0) {
            $targetStatus = PlotStatus::FullyPaid;
        } elseif ($recordedPaid > 0) {
            $targetStatus = PlotStatus::PartiallyPaid;
        } else {
            $targetStatus = PlotStatus::Booked;
        }

        $locked->update(['status' => $targetStatus]);
        if ($locked->plot !== null) {
            $locked->plot->update(['status' => $targetStatus]);
        }

        $this->eligibilityService->evaluate($locked);
    }
}
