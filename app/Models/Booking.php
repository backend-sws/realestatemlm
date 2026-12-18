<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IncomeType;
use App\Enums\PlotStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_number',
    'customer_lead_id',
    'plot_id',
    'active_plot_id',
    'seller_associate_id',
    'agreed_price',
    'discount_amount',
    'commission_rate',
    'discount_approved_by',
    'token_amount',
    'payment_terms',
    'registry_status',
    'registry_document_path',
    'registry_verified_at',
    'registry_verified_by',
    'status',
    'sale_verified_at',
    'sale_verified_by',
    'eligible_at',
    'cancelled_at',
    'refund_amount',
])]
class Booking extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'agreed_price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'token_amount' => 'decimal:2',
            'refund_amount' => 'decimal:2',
            'payment_terms' => 'array',
            'status' => PlotStatus::class,
            'registry_verified_at' => 'datetime',
            'sale_verified_at' => 'datetime',
            'eligible_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'customer_lead_id');
    }

    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'seller_associate_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalePayment::class)->orderBy('installment_no');
    }

    public function brokerageReceipts(): HasMany
    {
        return $this->hasMany(BrokerageReceipt::class)->latest();
    }

    public function businessLedgers(): HasMany
    {
        return $this->hasMany(AssociateBusinessLedger::class)->latest();
    }

    public function commissionLedgers(): HasMany
    {
        return $this->hasMany(CommissionLedger::class)->orderBy('upline_depth');
    }

    public function resolvedCommissionRate(?float $companyDefault = null): float
    {
        if ($this->commission_rate !== null) {
            return round((float) $this->commission_rate, 2);
        }

        if ($this->plot?->commission_rate !== null) {
            return round((float) $this->plot->commission_rate, 2);
        }

        if ($this->plot?->project?->commission_rate !== null) {
            return round((float) $this->plot->project->commission_rate, 2);
        }

        if ($this->seller?->commission_rate !== null) {
            return round((float) $this->seller->commission_rate, 2);
        }

        return round($companyDefault ?? 5.00, 2);
    }

    public function netPayablePrice(): float
    {
        return max(0.0, (float) $this->agreed_price - (float) $this->discount_amount);
    }

    public function totalPaidAmount(): float
    {
        return (float) $this->payments()
            ->where(fn ($q) => $q->whereNull('verification_status')->orWhere('verification_status', '!=', 'REJECTED'))
            ->sum('paid_amount');
    }

    public function totalVerifiedPaidAmount(): float
    {
        return (float) $this->payments()
            ->where(fn ($q) => $q->whereNull('verification_status')->orWhereNotIn('verification_status', ['PENDING', 'REJECTED']))
            ->sum('paid_amount');
    }

    public function totalClearedBrokerage(): float
    {
        return (float) $this->brokerageReceipts()
            ->whereNotNull('cleared_date')
            ->sum('commissionable_brokerage');
    }

    public function isCommissionEligible(): bool
    {
        return $this->eligible_at !== null && $this->cancelled_at === null;
    }

    public function totalCommissionGenerated(): float
    {
        return round((float) $this->commissionLedgers()
            ->whereIn('income_type', [IncomeType::Direct->value, IncomeType::Team->value])
            ->where('amount', '>', 0)
            ->sum('amount'), 2);
    }

    public function maxRefundableAmount(): float
    {
        return max(0.0, round($this->totalVerifiedPaidAmount() - $this->totalCommissionGenerated() - (float) ($this->refund_amount ?? 0), 2));
    }
}
