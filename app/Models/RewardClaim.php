<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RewardClaimStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'associate_id',
    'rank_slab_id',
    'group_business_snapshot',
    'self_business_snapshot',
    'status',
    'verified_by',
    'approved_by',
    'approved_at',
    'delivery_proof',
    'remarks',
])]
class RewardClaim extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group_business_snapshot' => 'decimal:2',
            'self_business_snapshot' => 'decimal:2',
            'status' => RewardClaimStatus::class,
            'approved_at' => 'datetime',
        ];
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function rankSlab(): BelongsTo
    {
        return $this->belongsTo(RankSlab::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
