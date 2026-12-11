<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'project_id',
    'name',
])]
class ProjectBlock extends Model
{
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class)->orderBy('plot_number');
    }

    /**
     * Re-link any orphaned plots (project_block_id IS NULL) to blocks matching their block_sector.
     */
    public static function relinkOrphanPlots(?int $projectId = null): void
    {
        $blocks = self::query()
            ->when($projectId !== null && $projectId > 0, fn ($q) => $q->where('project_id', $projectId))
            ->get(['id', 'project_id', 'name']);

        foreach ($blocks as $block) {
            Plot::query()
                ->where('project_id', $block->project_id)
                ->whereNull('project_block_id')
                ->whereRaw('LOWER(TRIM(block_sector)) = ?', [strtolower(trim($block->name))])
                ->update(['project_block_id' => $block->id]);
        }
    }
}
