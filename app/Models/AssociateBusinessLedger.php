<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'associate_id',
    'booking_id',
    'self_business_delta',
    'group_business_delta',
    'period_key',
    'entry_type',
    'reversal_of_id',
    'notes',
    'created_by',
])]
class AssociateBusinessLedger extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'self_business_delta' => 'decimal:2',
            'group_business_delta' => 'decimal:2',
        ];
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function reversalOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reversal_of_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
