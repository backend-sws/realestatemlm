<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CommissionStatus;
use App\Enums\IncomeType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'associate_id',
    'income_type',
    'idempotency_key',
    'upline_depth',
    'rank_level',
    'rank_name',
    'rank_snapshot_rate',
    'commission_base',
    'allocated_rate_below',
    'differential_rate',
    'amount',
    'status',
    'policy_version',
    'payout_batch_id',
    'reversal_of_id',
    'decision_reason',
    'approved_by',
    'approved_at',
    'created_by',
])]
class CommissionLedger extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'income_type' => IncomeType::class,
            'status' => CommissionStatus::class,
            'rank_snapshot_rate' => 'decimal:2',
            'commission_base' => 'decimal:2',
            'allocated_rate_below' => 'decimal:2',
            'differential_rate' => 'decimal:2',
            'amount' => 'decimal:2',
            'approved_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function payoutBatch(): BelongsTo
    {
        return $this->belongsTo(PayoutBatch::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
