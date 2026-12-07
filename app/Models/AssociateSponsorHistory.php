<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'associate_id',
    'previous_sponsor_id',
    'new_sponsor_id',
    'changed_by',
    'approved_by',
    'reason',
])]
class AssociateSponsorHistory extends Model
{
    public function associate(): BelongsTo
    {
        return $this->belongsTo(Associate::class);
    }

    public function previousSponsor(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'previous_sponsor_id');
    }

    public function newSponsor(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'new_sponsor_id');
    }
}
