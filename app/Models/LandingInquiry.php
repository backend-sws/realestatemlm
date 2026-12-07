<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'full_name',
    'mobile',
    'normalized_mobile',
    'preferred_area',
    'plot_dimension',
    'inquiry_type',
    'status',
    'assigned_to_user_id',
    'referred_by_associate_id',
    'notes',
])]
class LandingInquiry extends Model
{
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_user_id');
    }

    public function referredByAssociate(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'referred_by_associate_id');
    }
}
