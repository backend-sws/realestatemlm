<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'associate_id',
    'associate_loan_id',
    'type',
    'amount',
    'payment_date',
    'payment_mode',
    'transaction_ref',
    'notes',
    'created_by',
])]
class AssociateAdvanceTransaction extends Model
{
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_date' => 'date',
        ];
    }

    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function loan(): BelongsTo
    {
        return $this->belongsTo(AssociateLoan::class, 'associate_loan_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
