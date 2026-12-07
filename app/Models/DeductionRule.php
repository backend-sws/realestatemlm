<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'code',
    'name',
    'rule_type',
    'rate_percent',
    'min_threshold_amount',
    'requires_pan',
    'higher_rate_without_pan',
    'is_active',
    'notes',
    'updated_by',
])]
class DeductionRule extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'rate_percent' => 'decimal:2',
            'min_threshold_amount' => 'decimal:2',
            'requires_pan' => 'boolean',
            'higher_rate_without_pan' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
