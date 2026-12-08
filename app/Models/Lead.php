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
    'lead_category_id',
    'lead_source_id',
    'alternate_mobile',
    'estimated_price',
    'address',
    'country',
    'state',
    'pincode',
    'lead_date',
    'follow_up_date',
    'next_follow_up_date',
    'priority',
    'remark',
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
            'estimated_price' => 'decimal:2',
            'consent_given' => 'boolean',
            'first_touch_at' => 'datetime',
            'lead_date' => 'date',
            'follow_up_date' => 'date',
            'next_follow_up_date' => 'date',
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

    public function followUps(): HasMany
    {
        return $this->hasMany(LeadFollowUp::class)->latest('follow_up_date');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(LeadCategory::class, 'lead_category_id');
    }

    public function leadSource(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'lead_source_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_lead_id');
    }
}
