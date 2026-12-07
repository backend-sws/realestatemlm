<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlotStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'plot_number',
    'area',
    'unit',
    'facing',
    'base_price',
    'premium_discount',
    'status',
    'held_by_associate_id',
    'hold_expires_at',
])]
class Plot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'area' => 'decimal:2',
            'base_price' => 'decimal:2',
            'premium_discount' => 'decimal:2',
            'status' => PlotStatus::class,
            'hold_expires_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function holder(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'held_by_associate_id');
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PlotPriceHistory::class)->latest();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function netPrice(): float
    {
        return max(0.0, (float) $this->base_price + (float) $this->premium_discount);
    }

    public function isHoldExpired(): bool
    {
        return $this->status === PlotStatus::Held
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isPast();
    }
}
