<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'mobile',
    'normalized_mobile',
    'email',
    'normalized_email',
    'city',
    'budget',
    'source',
    'consent_given',
    'interested_project_id',
    'interested_plot_id',
    'owner_associate_id',
    'status',
    'duplicate_of_lead_id',
    'conflict_resolved_by',
    'resolution_notes',
    'first_touch_at',
    'created_by',
])]
class Lead extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'budget' => 'decimal:2',
            'consent_given' => 'boolean',
            'first_touch_at' => 'datetime',
        ];
    }

    public function ownerAssociate(): BelongsTo
    {
        return $this->belongsTo(Associate::class, 'owner_associate_id');
    }

    public function interestedProject(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'interested_project_id');
    }

    public function interestedPlot(): BelongsTo
    {
        return $this->belongsTo(Plot::class, 'interested_plot_id');
    }

    public function duplicateOf(): BelongsTo
    {
        return $this->belongsTo(self::class, 'duplicate_of_lead_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class)->latest();
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class)->latest('scheduled_at');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_lead_id');
    }
}
