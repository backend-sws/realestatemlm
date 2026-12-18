<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlotStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'project_block_id',
    'land_parcel_id',
    'parent_plot_id',
    'plot_number',
    'suffix',
    'block_sector',
    'property_type',
    'area',
    'unit',
    'width_ft',
    'length_ft',
    'facing',
    'plc_charge_id',
    'is_corner',
    'front_road_width_ft',
    'side_road_width_ft',
    'base_price',
    'commission_rate',
    'premium_discount',
    'status',
    'is_subdivided_parent',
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
            'width_ft' => 'decimal:2',
            'length_ft' => 'decimal:2',
            'is_corner' => 'boolean',
            'front_road_width_ft' => 'decimal:2',
            'side_road_width_ft' => 'decimal:2',
            'base_price' => 'decimal:2',
            'commission_rate' => 'decimal:2',
            'premium_discount' => 'decimal:2',
            'status' => PlotStatus::class,
            'is_subdivided_parent' => 'boolean',
            'hold_expires_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function block(): BelongsTo
    {
        return $this->belongsTo(ProjectBlock::class, 'project_block_id');
    }

    public function plcCharge(): BelongsTo
    {
        return $this->belongsTo(PlcCharge::class, 'plc_charge_id');
    }

    public function plotHolds(): HasMany
    {
        return $this->hasMany(PlotHold::class)->latest();
    }

    public function landParcel(): BelongsTo
    {
        return $this->belongsTo(LandParcel::class);
    }

    public function parentPlot(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_plot_id');
    }

    public function childPlots(): HasMany
    {
        return $this->hasMany(self::class, 'parent_plot_id')->orderBy('plot_number');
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

    public function ratePerUnit(): float
    {
        if ((float) $this->area <= 0.0) {
            return 0.0;
        }

        return round($this->netPrice() / (float) $this->area, 2);
    }

    public function isHoldExpired(): bool
    {
        return $this->status === PlotStatus::Held
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isPast();
    }

    public function isDeletable(): bool
    {
        if ($this->status !== PlotStatus::Available || $this->held_by_associate_id !== null || $this->is_subdivided_parent) {
            return false;
        }

        if ($this->bookings()->exists() || $this->plotHolds()->exists() || $this->childPlots()->exists()) {
            return false;
        }

        return ! Lead::query()->where('interested_plot_id', $this->id)->exists();
    }

    public function scopeOrderByPlotNumberNatural(Builder $query): Builder
    {
        return $query->orderByRaw(
            "CAST(IF(SUBSTRING_INDEX(plot_number, '-', -1) REGEXP '^[0-9]+$', SUBSTRING_INDEX(plot_number, '-', -1), SUBSTRING_INDEX(SUBSTRING_INDEX(plot_number, '-', -2), '-', 1)) AS UNSIGNED), LENGTH(plot_number), plot_number"
        );
    }
}
