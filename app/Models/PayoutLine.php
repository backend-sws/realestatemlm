<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'payout_batch_id',
    'associate_id',
    'direct_income',
    'team_income',
    'back_forward',
    'total_income',
    'tds_amount',
    'processing_charge',
    'loan_deduction',
    'payable_amount',
    'carry_forward',
    'rolled_into_batch_id',
    'payment_mode',
    'bank_reference',
    'paid_status',
    'paid_at',
    'remarks',
])]
class PayoutLine extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'direct_income' => 'decimal:2',
            'team_income' => 'decimal:2',
            'back_forward' => 'decimal:2',
            'total_income' => 'decimal:2',
            'tds_amount' => 'decimal:2',
            'processing_charge' => 'decimal:2',
            'loan_deduction' => 'decimal:2',
            'payable_amount' => 'decimal:2',
            'carry_forward' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(PayoutBatch::class, 'payout_batch_id');
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function totalDeductions(): float
    {
        return round((float) $this->tds_amount + (float) $this->processing_charge + (float) $this->loan_deduction, 2);
    }
}
