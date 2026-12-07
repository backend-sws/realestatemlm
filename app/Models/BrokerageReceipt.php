<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'invoice_number',
    'gross_brokerage',
    'gst_tax_component',
    'external_broker_share',
    'commissionable_brokerage',
    'cleared_amount',
    'cleared_date',
    'confirmed_by',
    'notes',
])]
class BrokerageReceipt extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gross_brokerage' => 'decimal:2',
            'gst_tax_component' => 'decimal:2',
            'external_broker_share' => 'decimal:2',
            'commissionable_brokerage' => 'decimal:2',
            'cleared_amount' => 'decimal:2',
            'cleared_date' => 'date',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
