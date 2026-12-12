<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id',
    'installment_no',
    'due_date',
    'due_amount',
    'paid_amount',
    'payment_mode',
    'bank_name',
    'bank_reference',
    'receipt_number',
    'payment_slip_path',
    'paid_at',
    'verified_by',
    'verification_status',
    'verified_at',
])]
class SalePayment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'due_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function isPendingVerification(): bool
    {
        return $this->verification_status === 'PENDING';
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'VERIFIED' || $this->verification_status === null;
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }
}
