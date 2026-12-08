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
    public function recordPayment(User $actor, Booking $booking, array $data, ?UploadedFile $paymentSlip = null): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('Only authorized staff can record customer payments.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $data, $paymentSlip): ServiceResult {
            $locked = Booking::query()->with('plot')->lockForUpdate()->findOrFail($booking->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cannot record payments on a cancelled booking.', 'BOOKING_CANCELLED');
            }

            $nextInstallment = ((int) $locked->payments()->max('installment_no')) + 1;
            $paidAmount = (float) $data['paid_amount'];

            $slipPath = $paymentSlip !== null
                ? Storage::disk('local')->putFile("payment-slips/{$locked->id}", $paymentSlip)
                : null;

            $payment = SalePayment::query()->create([
                'booking_id' => $locked->id,
                'installment_no' => $nextInstallment,
                'due_date' => $data['due_date'] ?? now()->toDateString(),
                'due_amount' => $data['due_amount'] ?? $paidAmount,
                'paid_amount' => $paidAmount,
                'payment_mode' => $data['payment_mode'],
                'bank_reference' => $data['bank_reference'] ?? null,
                'receipt_number' => app(IdFormatService::class)->generate(
                    'receipt',
                    fn (string $code): bool => SalePayment::query()->where('receipt_number', $code)->exists(),
                ),
                'payment_slip_path' => $slipPath,
                'paid_at' => $data['paid_at'] ?? now(),
                'verified_by' => $actor->id,
            ]);

            $totalPaid = $locked->totalPaidAmount();
            $netPayable = $locked->netPayablePrice();

            if ($totalPaid >= $netPayable && $netPayable > 0) {
                $targetStatus = $locked->registry_status === 'VERIFIED' && $locked->sale_verified_at !== null
                    ? PlotStatus::SoldRegistered
                    : PlotStatus::FullyPaid;
            } else {
                $targetStatus = PlotStatus::PartiallyPaid;
            }

            $locked->update(['status' => $targetStatus]);
            $locked->plot->update(['status' => $targetStatus]);

            $this->recordAudit(
                action: 'SALE_PAYMENT_RECORDED',
                entityType: SalePayment::class,
                entityId: $payment->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'receipt_number' => $payment->receipt_number,
                    'paid_amount' => $paidAmount,
                    'total_paid' => $totalPaid,
                ],
            );

            $this->eligibilityService->evaluate($locked);

            return $this->ok("Payment receipt {$payment->receipt_number} recorded (₹".number_format($paidAmount, 2).').', $payment, 201);
        });
    }
}
