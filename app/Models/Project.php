<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_code',
    'name',
    'promoter_name',
    'location',
    'city',
    'state',
    'district',
    'map_pin',
    'rera_number',
    'rera_status',
    'documents',
    'status',
    'commission_rate',
    'is_featured_on_landing',
    'cover_image_path',
])]
class Project extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'documents' => 'array',
            'commission_rate' => 'decimal:2',
            'is_featured_on_landing' => 'boolean',
        ];
    }

    public function landParcels(): HasMany
    {
        return $this->hasMany(LandParcel::class)->orderBy('parcel_code');
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(ProjectBlock::class)->orderBy('name');
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }

    public function siteVisits(): HasMany
    {
        return $this->hasMany(SiteVisit::class);
    }
}
