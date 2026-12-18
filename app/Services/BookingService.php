<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\Booking;
use App\Models\CompanySettings;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\SalePayment;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\HasStatusTransitions;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class BookingService extends BaseService
{
    use HasStatusTransitions;

    public function __construct(
        private readonly SaleEligibilityService $eligibilityService,
        private readonly CommissionReversalService $reversalService,
    ) {}

    /**
     * Create a plot booking using row-level locking and DB unique active_plot_id to prevent double booking (A05).
     *
     * @param  array<string, mixed>  $data
     */
    public function createBooking(User $actor, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::Associate) && ! $actor->canAccess('module.bookings.create')) {
            throw new UnauthorizedActionException('You do not have permission to create bookings.');
        }

        try {
            return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
                $plot = Plot::query()->with('project')->lockForUpdate()->findOrFail($data['plot_id']);
                $lead = Lead::query()->findOrFail($data['customer_lead_id']);
                $seller = Associate::query()->with('user')->findOrFail($data['seller_associate_id']);

                if (! $seller->isActive() || $seller->user === null || ! $seller->user->isActive()) {
                    throw new BusinessRuleException('Primary closing Associate must be active.', 'INACTIVE_SELLER');
                }

                if ($plot->isHoldExpired()) {
                    $plot->status = PlotStatus::Available;
                }

                if ($plot->status === PlotStatus::Held && $plot->held_by_associate_id !== null && $plot->held_by_associate_id !== $seller->id) {
                    throw new BusinessRuleException(
                        "Plot {$plot->plot_number} is currently held by another Associate until {$plot->hold_expires_at?->format('d M Y H:i')}.",
                        'PLOT_HELD_BY_ANOTHER_ASSOCIATE',
                        409,
                    );
                }

                if (! in_array($plot->status, [PlotStatus::Available, PlotStatus::Held], true)) {
                    throw new BusinessRuleException(
                        "Plot {$plot->plot_number} is already {$plot->status->label()} and cannot be booked.",
                        'PLOT_ALREADY_BOOKED',
                        409,
                    );
                }

                $agreedPrice = (float) $data['agreed_price'];
                $discount = (float) ($data['discount_amount'] ?? 0);
                if ($discount > 0 && ! $actor->canAccess('module.bookings.create') && ! $actor->canAccess('module.bookings.edit')) {
                    throw new BusinessRuleException('Discount requires Booking Create or Edit permission.', 'DISCOUNT_APPROVAL_REQUIRED');
                }

                $settings = CompanySettings::query()->latest('policy_version')->first();
                $defaultRate = (float) ($settings?->default_commission_rate ?? 5.00);
                $explicitRate = array_key_exists('commission_rate', $data) && $data['commission_rate'] !== null && $data['commission_rate'] !== ''
                    ? round((float) $data['commission_rate'], 2)
                    : null;
                $resolvedRate = $explicitRate
                    ?? ($plot->commission_rate !== null ? round((float) $plot->commission_rate, 2) : null)
                    ?? ($plot->project?->commission_rate !== null ? round((float) $plot->project->commission_rate, 2) : null)
                    ?? ($seller->commission_rate !== null ? round((float) $seller->commission_rate, 2) : null)
                    ?? $defaultRate;

                $tokenAmount = (float) ($data['token_amount'] ?? 0);
                $requireVerification = (bool) ($data['require_verification'] ?? false);
                $bookingNumber = app(IdFormatService::class)->generate(
                    'booking',
                    fn (string $code): bool => Booking::query()->where('booking_number', $code)->exists(),
                );

                $booking = Booking::query()->create([
                    'booking_number' => $bookingNumber,
                    'customer_lead_id' => $lead->id,
                    'plot_id' => $plot->id,
                    'active_plot_id' => $plot->id,
                    'seller_associate_id' => $seller->id,
                    'agreed_price' => $agreedPrice,
                    'discount_amount' => $discount,
                    'commission_rate' => $resolvedRate,
                    'discount_approved_by' => $discount > 0 ? $actor->id : null,
                    'token_amount' => $tokenAmount,
                    'payment_terms' => ['notes' => $data['payment_terms'] ?? 'Standard installment plan'],
                    'registry_status' => 'PENDING',
                    'status' => PlotStatus::Booked,
                ]);

                $plot->update([
                    'status' => PlotStatus::Booked,
                    'held_by_associate_id' => null,
                    'hold_expires_at' => null,
                ]);

                $lead->update(['status' => 'CONVERTED']);

                if ($tokenAmount > 0) {
                    $isInstantVerified = ! $requireVerification && $actor->canAccessAdminPanel();

                    SalePayment::query()->create([
                        'booking_id' => $booking->id,
                        'installment_no' => 1,
                        'due_date' => now()->toDateString(),
                        'due_amount' => $tokenAmount,
                        'paid_amount' => $tokenAmount,
                        'payment_mode' => $data['payment_mode'] ?? 'BANK_TRANSFER',
                        'bank_name' => $data['bank_name'] ?? null,
                        'bank_reference' => $data['bank_reference'] ?? null,
                        'receipt_number' => app(IdFormatService::class)->generate(
                            'receipt',
                            fn (string $code): bool => SalePayment::query()->where('receipt_number', $code)->exists(),
                        ),
                        'paid_at' => now(),
                        'verification_status' => $isInstantVerified ? 'VERIFIED' : 'PENDING',
                        'verified_by' => $isInstantVerified ? $actor->id : null,
                        'verified_at' => $isInstantVerified ? now() : null,
                    ]);

                    if ($tokenAmount >= $booking->netPayablePrice() && $booking->netPayablePrice() > 0) {
                        $booking->update(['status' => PlotStatus::FullyPaid]);
                        $plot->update(['status' => PlotStatus::FullyPaid]);
                    } else {
                        $booking->update(['status' => PlotStatus::PartiallyPaid]);
                        $plot->update(['status' => PlotStatus::PartiallyPaid]);
                    }
                }

                $this->recordAudit(
                    action: 'BOOKING_CREATED',
                    entityType: Booking::class,
                    entityId: $booking->id,
                    after: [
                        'booking_number' => $bookingNumber,
                        'plot_id' => $plot->id,
                        'seller_associate_id' => $seller->id,
                        'agreed_price' => $agreedPrice,
                        'token_amount' => $tokenAmount,
                        'initial_payment_status' => $tokenAmount > 0 ? ($requireVerification ? 'PENDING' : 'VERIFIED') : 'NONE',
                    ],
                );

                if (! $requireVerification || $tokenAmount <= 0) {
                    $this->eligibilityService->evaluate($booking);
                }

                return $this->ok("Booking {$bookingNumber} created for Plot {$plot->plot_number}.", $booking, 201);
            });
        } catch (QueryException $exception) {
            if (str_contains(strtolower($exception->getMessage()), 'active_plot_id') || str_contains($exception->getMessage(), '1062')) {
                throw new BusinessRuleException('This plot already has an active booking.', 'PLOT_DOUBLE_BOOKING_BLOCKED', 409, previous: $exception);
            }

            throw $exception;
        }
    }

    /**
     * Mark sale & registry verification (Sales Admin / Super Admin).
     */
    public function verifySaleAndRegistry(
        User $actor,
        Booking $booking,
        string $registryStatus,
        bool $verifySale,
        string $notes,
        ?UploadedFile $registryDocument = null,
    ): ServiceResult {
        if (! $actor->canAccess('module.bookings.approve')) {
            throw new UnauthorizedActionException('You do not have permission to verify sales and registry.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $registryStatus, $verifySale, $notes, $registryDocument): ServiceResult {
            $locked = Booking::query()->with('plot')->lockForUpdate()->findOrFail($booking->id);
            $before = $locked->only(['registry_status', 'sale_verified_at', 'status']);

            $registryDocPath = $locked->registry_document_path;
            if ($registryDocument !== null) {
                $registryDocPath = Storage::disk('local')->putFile("registry-docs/{$locked->id}", $registryDocument);
            }

            $updates = [
                'registry_status' => $registryStatus,
                'registry_document_path' => $registryDocPath,
                'registry_verified_at' => $registryStatus === 'VERIFIED' ? ($locked->registry_verified_at ?? now()) : null,
                'registry_verified_by' => $registryStatus === 'VERIFIED' ? $actor->id : null,
            ];

            if ($verifySale) {
                $updates['sale_verified_at'] = $locked->sale_verified_at ?? now();
                $updates['sale_verified_by'] = $actor->id;

                if ($registryStatus === 'VERIFIED' && $locked->totalVerifiedPaidAmount() >= $locked->netPayablePrice()) {
                    $updates['status'] = PlotStatus::SoldRegistered;
                    $locked->plot->update(['status' => PlotStatus::SoldRegistered]);
                } elseif ($registryStatus !== 'VERIFIED' && $locked->status === PlotStatus::FullyPaid) {
                    $updates['status'] = PlotStatus::RegistryPending;
                    $locked->plot->update(['status' => PlotStatus::RegistryPending]);
                }
            }

            $locked->update($updates);

            $this->recordAudit(
                action: 'BOOKING_VERIFICATION_UPDATED',
                entityType: Booking::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->only(['registry_status', 'sale_verified_at', 'status']),
                reason: $notes,
            );

            $this->eligibilityService->evaluate($locked);

            return $this->ok("Verification updated for {$locked->booking_number}.", $locked->fresh());
        });
    }

    /**
     * Update booking pricing, discount, or payment terms (Sales Admin / Super Admin).
     *
     * @param  array<string, mixed>  $data
     */
    public function updateBooking(User $actor, Booking $booking, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.bookings.edit')) {
            throw new UnauthorizedActionException('You do not have permission to edit bookings.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $data): ServiceResult {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cancelled bookings cannot be edited.', 'BOOKING_CANCELLED');
            }

            $before = $locked->only(['agreed_price', 'discount_amount', 'payment_terms']);
            $discount = (float) ($data['discount_amount'] ?? 0);

            $locked->update([
                'agreed_price' => (float) $data['agreed_price'],
                'discount_amount' => $discount,
                'discount_approved_by' => $discount > 0 ? $actor->id : $locked->discount_approved_by,
                'payment_terms' => ['notes' => $data['payment_terms'] ?? ($locked->payment_terms['notes'] ?? '')],
            ]);

            $this->recordAudit(
                action: 'BOOKING_UPDATED',
                entityType: Booking::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->only(['agreed_price', 'discount_amount', 'payment_terms']),
                reason: $data['reason'],
            );

            $this->eligibilityService->evaluate($locked);

            return $this->ok("Booking {$locked->booking_number} updated.", $locked->fresh());
        });
    }

    /**
     * Cancel or refund a booking, release active_plot_id lock, and clear eligibility while preserving financial history.
     */
    public function cancelBooking(User $actor, Booking $booking, float $refundAmount, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.bookings.delete') && ! $actor->canAccess('btn.reverse')) {
            throw new UnauthorizedActionException('You do not have permission to cancel bookings.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $refundAmount, $reason): ServiceResult {
            $locked = Booking::query()->with('plot')->lockForUpdate()->findOrFail($booking->id);

            if ($locked->payments()->where('verification_status', 'PENDING')->exists()) {
                throw new BusinessRuleException(
                    'Please verify or reject all pending payment(s) first before cancelling or refunding this booking.',
                    'PENDING_PAYMENTS_MUST_BE_RESOLVED_FIRST',
                );
            }

            $totalPaid = $locked->totalVerifiedPaidAmount();
            $commissionGenerated = $locked->totalCommissionGenerated();
            $remainingRefundable = $locked->maxRefundableAmount();

            if ($locked->cancelled_at !== null) {
                $alreadyRefunded = round((float) $locked->refund_amount, 2);

                if ($refundAmount <= 0 || $remainingRefundable <= 0.0) {
                    throw new BusinessRuleException('This booking is already cancelled.', 'BOOKING_ALREADY_CANCELLED');
                }

                if ($refundAmount > $remainingRefundable + 0.01) {
                    throw new BusinessRuleException(
                        'Additional refund (₹'.number_format($refundAmount, 2).') exceeds remaining refundable amount (₹'.number_format($remainingRefundable, 2).($commissionGenerated > 0 ? ' after deducting ₹'.number_format($commissionGenerated, 2).' non-refundable commission' : '').').',
                        'REFUND_EXCEEDS_PAID',
                    );
                }

                $newRefundTotal = round($alreadyRefunded + $refundAmount, 2);
                $locked->update([
                    'status' => PlotStatus::Refunded,
                    'refund_amount' => $newRefundTotal,
                ]);
                $locked->plot->update([
                    'status' => PlotStatus::Available,
                    'held_by_associate_id' => null,
                    'hold_expires_at' => null,
                ]);

                $this->recordAudit(
                    action: 'BOOKING_ADDITIONAL_REFUND',
                    entityType: Booking::class,
                    entityId: $locked->id,
                    before: ['refund_amount' => $alreadyRefunded],
                    after: ['refund_amount' => $newRefundTotal, 'tranche_amount' => $refundAmount],
                    reason: $reason,
                );

                return $this->ok(
                    'Additional refund of ₹'.number_format($refundAmount, 2)." recorded for {$locked->booking_number}. Total refunded: ₹".number_format($newRefundTotal, 2).'.',
                    $locked->fresh(),
                );
            }

            if ($refundAmount > $remainingRefundable + 0.01) {
                throw new BusinessRuleException(
                    'Refund amount (₹'.number_format($refundAmount, 2).') exceeds maximum refundable amount (₹'.number_format($remainingRefundable, 2).($commissionGenerated > 0 ? ' after deducting ₹'.number_format($commissionGenerated, 2).' non-refundable commission' : '').').',
                    'REFUND_EXCEEDS_PAID',
                );
            }

            $before = $locked->only(['status', 'active_plot_id', 'eligible_at', 'refund_amount']);
            $targetStatus = $refundAmount > 0 ? PlotStatus::Refunded : PlotStatus::Cancelled;

            $locked->update([
                'status' => $targetStatus,
                'active_plot_id' => null,
                'eligible_at' => null,
                'cancelled_at' => now(),
                'refund_amount' => $refundAmount,
            ]);

            $locked->plot->update([
                'status' => PlotStatus::Available,
                'held_by_associate_id' => null,
                'hold_expires_at' => null,
            ]);

            if ($locked->businessLedgers()->where('entry_type', 'CREDIT')->exists() || $locked->commissionLedgers()->exists()) {
                $this->reversalService->reverseForBooking($actor, $locked, "Booking cancelled: {$reason}");
            }

            $this->recordAudit(
                action: 'BOOKING_CANCELLED',
                entityType: Booking::class,
                entityId: $locked->id,
                before: $before,
                after: [
                    'status' => $targetStatus->value,
                    'active_plot_id' => null,
                    'refund_amount' => $refundAmount,
                ],
                reason: $reason,
            );

            return $this->ok("Booking {$locked->booking_number} marked {$targetStatus->label()} and plot lock released.", $locked->fresh());
        });
    }
}
