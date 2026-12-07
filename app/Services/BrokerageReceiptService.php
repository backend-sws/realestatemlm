<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Booking;
use App\Models\BrokerageReceipt;
use App\Models\User;
use App\Support\ServiceResult;

class BrokerageReceiptService extends BaseService
{
    public function __construct(
        private readonly SaleEligibilityService $eligibilityService,
    ) {}

    /**
     * Confirm cleared company brokerage receipt (net of GST and external broker share) (A07).
     *
     * @param  array<string, mixed>  $data
     */
    public function confirmReceipt(User $actor, Booking $booking, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin or Finance Admin can confirm brokerage receipts.');
        }

        return $this->runInTransaction(function () use ($actor, $booking, $data): ServiceResult {
            $locked = Booking::query()->lockForUpdate()->findOrFail($booking->id);

            if ($locked->cancelled_at !== null) {
                throw new BusinessRuleException('Cannot record brokerage for a cancelled booking.', 'BOOKING_CANCELLED');
            }

            $gross = (float) $data['gross_brokerage'];
            $gst = (float) ($data['gst_tax_component'] ?? 0);
            $external = (float) ($data['external_broker_share'] ?? 0);
            $commissionable = round($gross - $gst - $external, 2);

            if ($commissionable <= 0) {
                throw new BusinessRuleException(
                    'Commissionable brokerage after GST and external broker share must be greater than zero.',
                    'INVALID_COMMISSIONABLE_BROKERAGE',
                );
            }

            $clearedAmount = (float) ($data['cleared_amount'] ?? $commissionable);
            if ($clearedAmount <= 0 || $clearedAmount > $gross) {
                throw new BusinessRuleException('Cleared amount must be positive and cannot exceed gross brokerage.', 'INVALID_CLEARED_AMOUNT');
            }

            $invoiceNumber = strtoupper(trim($data['invoice_number']));
            if (BrokerageReceipt::query()->where('invoice_number', $invoiceNumber)->exists()) {
                throw new BusinessRuleException("Invoice number '{$invoiceNumber}' is already recorded.", 'DUPLICATE_INVOICE');
            }

            $receipt = BrokerageReceipt::query()->create([
                'booking_id' => $locked->id,
                'invoice_number' => $invoiceNumber,
                'gross_brokerage' => $gross,
                'gst_tax_component' => $gst,
                'external_broker_share' => $external,
                'commissionable_brokerage' => $commissionable,
                'cleared_amount' => $clearedAmount,
                'cleared_date' => $data['cleared_date'],
                'confirmed_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordAudit(
                action: 'BROKERAGE_RECEIPT_CONFIRMED',
                entityType: BrokerageReceipt::class,
                entityId: $receipt->id,
                after: [
                    'booking_number' => $locked->booking_number,
                    'invoice_number' => $invoiceNumber,
                    'gross_brokerage' => $gross,
                    'gst_tax_component' => $gst,
                    'external_broker_share' => $external,
                    'commissionable_brokerage' => $commissionable,
                ],
                reason: $data['notes'] ?? 'Finance confirmed cleared company brokerage.',
            );

            $this->eligibilityService->evaluate($locked);

            return $this->ok(
                "Brokerage receipt {$invoiceNumber} confirmed (Commissionable Base: ₹".number_format($commissionable, 2).').',
                $receipt,
                201,
            );
        });
    }

    /**
     * Update brokerage receipt amounts and re-evaluate sale commission eligibility.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateReceipt(User $actor, BrokerageReceipt $receipt, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin or Finance Admin can update brokerage receipts.');
        }

        return $this->runInTransaction(function () use ($actor, $receipt, $data): ServiceResult {
            $locked = BrokerageReceipt::query()->with('booking')->lockForUpdate()->findOrFail($receipt->id);
            $before = $locked->toArray();

            $gross = (float) $data['gross_brokerage'];
            $gst = (float) ($data['gst_tax_component'] ?? 0);
            $external = (float) ($data['external_broker_share'] ?? 0);
            $commissionable = round($gross - $gst - $external, 2);

            if ($commissionable <= 0) {
                throw new BusinessRuleException('Commissionable brokerage after GST and external share must be positive.', 'INVALID_COMMISSIONABLE_BROKERAGE');
            }

            $clearedAmount = (float) ($data['cleared_amount'] ?? $commissionable);
            if ($clearedAmount <= 0 || $clearedAmount > $gross) {
                throw new BusinessRuleException('Cleared amount must be positive and cannot exceed gross brokerage.', 'INVALID_CLEARED_AMOUNT');
            }

            $locked->update([
                'gross_brokerage' => $gross,
                'gst_tax_component' => $gst,
                'external_broker_share' => $external,
                'commissionable_brokerage' => $commissionable,
                'cleared_amount' => $clearedAmount,
                'cleared_date' => $data['cleared_date'],
                'confirmed_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordAudit(
                action: 'BROKERAGE_RECEIPT_UPDATED',
                entityType: BrokerageReceipt::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->fresh()->toArray(),
                reason: $data['reason'],
            );

            if ($locked->booking !== null) {
                $this->eligibilityService->evaluate($locked->booking);
            }

            return $this->ok("Brokerage receipt {$locked->invoice_number} updated (Base: ₹".number_format($commissionable, 2).').', $locked);
        });
    }
}
