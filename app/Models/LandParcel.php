<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'parcel_code',
    'name',
    'survey_number',
    'total_area',
    'road_common_area',
    'width_ft',
    'length_ft',
    'unit',
    'default_rate_per_unit',
    'facing_default',
    'front_road_name',
    'front_road_width_ft',
    'north_boundary',
    'east_boundary',
    'south_boundary',
    'west_boundary',
    'notes',
    'created_by',
])]
class LandParcel extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_area' => 'decimal:2',
            'road_common_area' => 'decimal:2',
            'width_ft' => 'decimal:2',
            'length_ft' => 'decimal:2',
            'front_road_width_ft' => 'decimal:2',
            'default_rate_per_unit' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class)->orderBy('plot_number');
    }

    public function sellablePlots(): HasMany
    {
        return $this->hasMany(Plot::class)->where('is_subdivided_parent', false)->orderBy('plot_number');
    }

    public function netSellableCapacity(): float
    {
        return max(0.0, (float) $this->total_area - (float) $this->road_common_area);
    }

    public function allocatedPlotArea(): float
    {
        return (float) $this->plots()->where('is_subdivided_parent', false)->sum('area');
    }

    public function remainingArea(): float
    {
        return max(0.0, round($this->netSellableCapacity() - $this->allocatedPlotArea(), 2));
    }

    public function utilizationPercent(): float
    {
        $capacity = $this->netSellableCapacity();
        if ($capacity <= 0.0) {
            return 0.0;
        }

        return min(100.0, round(($this->allocatedPlotArea() / $capacity) * 100, 1));
    }
}
