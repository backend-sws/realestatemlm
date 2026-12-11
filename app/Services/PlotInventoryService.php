<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\LandParcel;
use App\Models\Lead;
use App\Models\Plot;
use App\Models\PlotPriceHistory;
use App\Models\Project;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\HasStatusTransitions;

class PlotInventoryService extends BaseService
{
    use HasStatusTransitions;

    /**
     * Add a plot to a project inventory.
     *
     * @param  array<string, mixed>  $data
     */
    public function createPlot(User $actor, Project $project, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.plots.create')) {
            throw new UnauthorizedActionException('You do not have permission to add plots.');
        }

        return $this->runInTransaction(function () use ($actor, $project, $data): ServiceResult {
            $plotNumber = strtoupper(trim($data['plot_number']));

            if (Plot::query()->where('project_id', $project->id)->where('plot_number', $plotNumber)->exists()) {
                throw new BusinessRuleException("Plot {$plotNumber} already exists in {$project->name}.", 'DUPLICATE_PLOT_NUMBER');
            }

            $plot = Plot::query()->create([
                'project_id' => $project->id,
                'land_parcel_id' => $data['land_parcel_id'] ?? null,
                'plot_number' => $plotNumber,
                'block_sector' => $data['block_sector'] ?? null,
                'area' => $data['area'],
                'unit' => $data['unit'] ?? 'sq.ft',
                'width_ft' => $data['width_ft'] ?? null,
                'length_ft' => $data['length_ft'] ?? null,
                'facing' => $data['facing'] ?? null,
                'is_corner' => (bool) ($data['is_corner'] ?? false),
                'front_road_width_ft' => isset($data['front_road_width_ft']) && $data['front_road_width_ft'] !== '' ? (float) $data['front_road_width_ft'] : null,
                'side_road_width_ft' => isset($data['side_road_width_ft']) && $data['side_road_width_ft'] !== '' ? (float) $data['side_road_width_ft'] : null,
                'base_price' => $data['base_price'],
                'premium_discount' => $data['premium_discount'] ?? 0,
                'status' => PlotStatus::Available,
            ]);

            $this->recordAudit(
                action: 'PLOT_CREATED',
                entityType: Plot::class,
                entityId: $plot->id,
                after: $plot->toArray(),
                reason: "Added to {$project->project_code} by {$actor->name}",
            );

            return $this->ok("Plot {$plotNumber} added to {$project->name}.", $plot, 201);
        });
    }

    /**
     * Update a plot's base price with mandatory audit reason and PlotPriceHistory record.
     */
    public function updatePrice(User $actor, Plot $plot, float $newPrice, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.plots.edit')) {
            throw new UnauthorizedActionException('You do not have permission to adjust plot prices.');
        }

        return $this->runInTransaction(function () use ($actor, $plot, $newPrice, $reason): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $oldPrice = (float) $locked->base_price;

            if (abs($oldPrice - $newPrice) < 0.01) {
                return $this->ok('Plot price unchanged.');
            }

            $locked->update(['base_price' => $newPrice]);

            PlotPriceHistory::query()->create([
                'plot_id' => $locked->id,
                'old_price' => $oldPrice,
                'new_price' => $newPrice,
                'changed_by' => $actor->id,
                'reason' => $reason,
            ]);

            $this->recordAudit(
                action: 'PLOT_PRICE_UPDATED',
                entityType: Plot::class,
                entityId: $locked->id,
                before: ['base_price' => $oldPrice],
                after: ['base_price' => $newPrice],
                reason: $reason,
            );

            return $this->ok("Plot {$locked->plot_number} price updated to ₹".number_format($newPrice, 2).'.', $locked);
        });
    }

    /**
     * Update plot specifications and price (logging PlotPriceHistory if base_price changed).
     *
     * @param  array<string, mixed>  $data
     */
    public function updatePlot(User $actor, Plot $plot, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.plots.edit')) {
            throw new UnauthorizedActionException('You do not have permission to update plots.');
        }

        return $this->runInTransaction(function () use ($actor, $plot, $data): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $before = $locked->toArray();
            $oldPrice = (float) $locked->base_price;
            $newPrice = (float) $data['base_price'];

            $locked->update([
                'plot_number' => isset($data['plot_number']) ? strtoupper(trim((string) $data['plot_number'])) : $locked->plot_number,
                'block_sector' => $data['block_sector'] ?? $locked->block_sector,
                'area' => $data['area'],
                'unit' => $data['unit'],
                'width_ft' => $data['width_ft'] ?? $locked->width_ft,
                'length_ft' => $data['length_ft'] ?? $locked->length_ft,
                'facing' => $data['facing'] ?? null,
                'is_corner' => array_key_exists('is_corner', $data) ? (bool) $data['is_corner'] : $locked->is_corner,
                'front_road_width_ft' => array_key_exists('front_road_width_ft', $data) ? ($data['front_road_width_ft'] !== '' && $data['front_road_width_ft'] !== null ? (float) $data['front_road_width_ft'] : null) : $locked->front_road_width_ft,
                'side_road_width_ft' => array_key_exists('side_road_width_ft', $data) ? ($data['side_road_width_ft'] !== '' && $data['side_road_width_ft'] !== null ? (float) $data['side_road_width_ft'] : null) : $locked->side_road_width_ft,
                'base_price' => $newPrice,
                'premium_discount' => $data['premium_discount'] ?? 0,
            ]);

            if (abs($oldPrice - $newPrice) >= 0.01) {
                PlotPriceHistory::query()->create([
                    'plot_id' => $locked->id,
                    'old_price' => $oldPrice,
                    'new_price' => $newPrice,
                    'changed_by' => $actor->id,
                    'reason' => $data['reason'] ?? 'Plot details updated',
                ]);
            }

            $this->recordAudit(
                action: 'PLOT_UPDATED',
                entityType: Plot::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->fresh()->toArray(),
                reason: $data['reason'] ?? "Updated by {$actor->name}",
            );

            return $this->ok("Plot {$locked->plot_number} updated.", $locked);
        });
    }

    /**
     * Place a time-limited hold on an available plot using row-level locking.
     */
    public function holdPlot(User $actor, Plot $plot, int $associateId, int $hours = 48): ServiceResult
    {
        if (! $actor->canAccess('module.plots.edit') && ! $actor->canAccess('module.plots.create')) {
            throw new UnauthorizedActionException('You do not have permission to place plot holds.');
        }

        return $this->runInTransaction(function () use ($plot, $associateId, $hours): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $associate = Associate::query()->findOrFail($associateId);

            if (! $associate->isActive()) {
                throw new BusinessRuleException('Only active Associates can hold a plot.', 'INACTIVE_ASSOCIATE');
            }

            if ($locked->isHoldExpired()) {
                $locked->status = PlotStatus::Available;
            }

            $this->assertCanTransition($locked->status, PlotStatus::Held, $locked->status->allowedTransitions(), 'Plot');

            $locked->update([
                'status' => PlotStatus::Held,
                'held_by_associate_id' => $associate->id,
                'hold_expires_at' => now()->addHours($hours),
            ]);

            $this->recordAudit(
                action: 'PLOT_HELD',
                entityType: Plot::class,
                entityId: $locked->id,
                after: [
                    'status' => PlotStatus::Held->value,
                    'held_by_associate_id' => $associate->id,
                    'hold_expires_at' => $locked->hold_expires_at?->toIso8601String(),
                ],
            );

            return $this->ok("Plot {$locked->plot_number} held for {$associate->associate_code} until {$locked->hold_expires_at?->format('d M Y H:i')}.", $locked);
        });
    }

    /**
     * Transition plot status manually (restricted to Super Admin / Project Manager).
     */
    public function changeStatus(User $actor, Plot $plot, PlotStatus $targetStatus, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.plots.edit')) {
            throw new UnauthorizedActionException('You do not have permission to change plot availability status.');
        }

        return $this->runInTransaction(function () use ($plot, $targetStatus, $reason): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $before = ['status' => $locked->status->value];

            if ($locked->is_subdivided_parent && $targetStatus === PlotStatus::Available) {
                throw new BusinessRuleException('Subdivided parent plots cannot be marked AVAILABLE because child plots already exist.', 'SUBDIVIDED_PARENT_LOCKED');
            }

            if ($locked->bookings()->whereNull('cancelled_at')->exists() && $targetStatus === PlotStatus::Available) {
                throw new BusinessRuleException('Cannot mark a plot AVAILABLE while an active booking exists.', 'ACTIVE_BOOKING_EXISTS');
            }

            $this->assertCanTransition($locked->status, $targetStatus, $locked->status->allowedTransitions(), 'Plot');

            $locked->update([
                'status' => $targetStatus,
                'held_by_associate_id' => $targetStatus === PlotStatus::Available ? null : $locked->held_by_associate_id,
                'hold_expires_at' => $targetStatus === PlotStatus::Available ? null : $locked->hold_expires_at,
            ]);

            $this->recordAudit(
                action: 'PLOT_STATUS_CHANGED',
                entityType: Plot::class,
                entityId: $locked->id,
                before: $before,
                after: ['status' => $targetStatus->value],
                reason: $reason,
            );

            return $this->ok("Plot {$locked->plot_number} marked {$targetStatus->label()}.", $locked);
        });
    }

    /**
     * Register a Master Land Parcel (mother land bank) to subdivide into sellable plots.
     *
     * @param  array<string, mixed>  $data
     */
    public function createLandParcel(User $actor, Project $project, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.plots.create')) {
            throw new UnauthorizedActionException('You do not have permission to register land parcels.');
        }

        return $this->runInTransaction(function () use ($actor, $project, $data): ServiceResult {
            $parcelCode = strtoupper(trim((string) $data['parcel_code']));

            if (LandParcel::query()->where('project_id', $project->id)->where('parcel_code', $parcelCode)->exists()) {
                throw new BusinessRuleException("Land parcel {$parcelCode} already exists in {$project->name}.", 'DUPLICATE_PARCEL_CODE');
            }

            $totalArea = round((float) $data['total_area'], 2);
            $roadArea = round((float) ($data['road_common_area'] ?? 0), 2);

            if ($roadArea >= $totalArea) {
                throw new BusinessRuleException('Road & common reserve area must be less than total land parcel area.', 'INVALID_PARCEL_AREA');
            }

            $parcel = LandParcel::query()->create([
                'project_id' => $project->id,
                'parcel_code' => $parcelCode,
                'name' => trim((string) $data['name']),
                'survey_number' => $data['survey_number'] ?? null,
                'total_area' => $totalArea,
                'road_common_area' => $roadArea,
                'width_ft' => isset($data['width_ft']) && $data['width_ft'] !== '' ? (float) $data['width_ft'] : null,
                'length_ft' => isset($data['length_ft']) && $data['length_ft'] !== '' ? (float) $data['length_ft'] : null,
                'unit' => $data['unit'] ?? 'sq.ft',
                'default_rate_per_unit' => isset($data['default_rate_per_unit']) && $data['default_rate_per_unit'] !== '' ? (float) $data['default_rate_per_unit'] : null,
                'facing_default' => $data['facing_default'] ?? null,
                'front_road_name' => $data['front_road_name'] ?? null,
                'front_road_width_ft' => isset($data['front_road_width_ft']) && $data['front_road_width_ft'] !== '' ? (float) $data['front_road_width_ft'] : null,
                'north_boundary' => $data['north_boundary'] ?? null,
                'east_boundary' => $data['east_boundary'] ?? null,
                'south_boundary' => $data['south_boundary'] ?? null,
                'west_boundary' => $data['west_boundary'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $actor->id,
            ]);

            $this->recordAudit(
                action: 'LAND_PARCEL_CREATED',
                entityType: LandParcel::class,
                entityId: $parcel->id,
                after: $parcel->toArray(),
                reason: "Master land parcel created by {$actor->name}",
            );

            return $this->ok("Master land parcel {$parcel->parcel_code} ({$parcel->name}) added.", $parcel, 201);
        });
    }

    /**
     * Subdivide a Master Land Parcel into smaller sellable plots (uniform grid or custom pieces).
     *
     * @param  array<string, mixed>  $data
     */
    public function subdivideLandParcel(User $actor, LandParcel $parcel, array $data): ServiceResult
    {
        if (! $actor->canAccess('module.plots.create')) {
            throw new UnauthorizedActionException('You do not have permission to subdivide land parcels.');
        }

        return $this->runInTransaction(function () use ($actor, $parcel, $data): ServiceResult {
            $lockedParcel = LandParcel::query()->with('project')->lockForUpdate()->findOrFail($parcel->id);
            $remaining = $lockedParcel->remainingArea();

            $pieces = [];
            if (($data['mode'] ?? 'UNIFORM') === 'CUSTOM' && is_array($data['pieces'] ?? null)) {
                foreach ($data['pieces'] as $piece) {
                    $w = isset($piece['width_ft']) && $piece['width_ft'] !== '' ? (float) $piece['width_ft'] : null;
                    $l = isset($piece['length_ft']) && $piece['length_ft'] !== '' ? (float) $piece['length_ft'] : null;
                    $area = isset($piece['area']) && (float) $piece['area'] > 0
                        ? round((float) $piece['area'], 2)
                        : ($w !== null && $l !== null ? round($w * $l, 2) : 0.0);

                    $pieces[] = [
                        'plot_number' => strtoupper(trim((string) $piece['plot_number'])),
                        'block_sector' => $piece['block_sector'] ?? $lockedParcel->parcel_code,
                        'area' => $area,
                        'width_ft' => $w,
                        'length_ft' => $l,
                        'facing' => $piece['facing'] ?? $lockedParcel->facing_default,
                        'is_corner' => (bool) ($piece['is_corner'] ?? false),
                        'front_road_width_ft' => isset($piece['front_road_width_ft']) && $piece['front_road_width_ft'] !== '' ? (float) $piece['front_road_width_ft'] : ($lockedParcel->front_road_width_ft ? (float) $lockedParcel->front_road_width_ft : null),
                        'side_road_width_ft' => isset($piece['side_road_width_ft']) && $piece['side_road_width_ft'] !== '' ? (float) $piece['side_road_width_ft'] : null,
                        'base_price' => round((float) $piece['base_price'], 2),
                    ];
                }
            } else {
                $prefix = strtoupper(trim((string) ($data['prefix'] ?? $lockedParcel->parcel_code.'-')));
                $startNumber = max(1, (int) ($data['start_number'] ?? 101));
                $count = max(1, (int) $data['count']);
                $w = isset($data['width_ft']) && $data['width_ft'] !== '' ? (float) $data['width_ft'] : null;
                $l = isset($data['length_ft']) && $data['length_ft'] !== '' ? (float) $data['length_ft'] : null;
                $area = isset($data['area']) && (float) $data['area'] > 0
                    ? round((float) $data['area'], 2)
                    : ($w !== null && $l !== null ? round($w * $l, 2) : 0.0);

                $rate = isset($data['rate_per_unit']) && $data['rate_per_unit'] !== ''
                    ? (float) $data['rate_per_unit']
                    : (float) ($lockedParcel->default_rate_per_unit ?? 0);

                $basePrice = isset($data['base_price']) && $data['base_price'] !== '' && (float) $data['base_price'] > 0
                    ? round((float) $data['base_price'], 2)
                    : round($area * $rate, 2);

                for ($i = 0; $i < $count; $i++) {
                    $pieces[] = [
                        'plot_number' => $prefix.($startNumber + $i),
                        'block_sector' => $data['block_sector'] ?? $lockedParcel->parcel_code,
                        'area' => $area,
                        'width_ft' => $w,
                        'length_ft' => $l,
                        'facing' => $data['facing'] ?? $lockedParcel->facing_default,
                        'is_corner' => ($i === 0 || $i === $count - 1) && (bool) ($data['mark_edges_corner'] ?? false),
                        'front_road_width_ft' => isset($data['front_road_width_ft']) && $data['front_road_width_ft'] !== '' ? (float) $data['front_road_width_ft'] : ($lockedParcel->front_road_width_ft ? (float) $lockedParcel->front_road_width_ft : null),
                        'side_road_width_ft' => isset($data['side_road_width_ft']) && $data['side_road_width_ft'] !== '' && (($i === 0 || $i === $count - 1) && (bool) ($data['mark_edges_corner'] ?? false)) ? (float) $data['side_road_width_ft'] : null,
                        'base_price' => $basePrice,
                    ];
                }
            }

            if ($pieces === []) {
                throw new BusinessRuleException('At least one plot piece must be generated.', 'EMPTY_SUBDIVISION');
            }

            $totalRequestedArea = round(array_sum(array_column($pieces, 'area')), 2);
            if ($totalRequestedArea <= 0.0) {
                throw new BusinessRuleException('Total subdivided plot area must be greater than zero.', 'INVALID_SUBDIVISION_AREA');
            }

            if ($totalRequestedArea > $remaining + 0.01) {
                throw new BusinessRuleException(
                    "Requested area ({$totalRequestedArea} {$lockedParcel->unit}) exceeds remaining parcel capacity ({$remaining} {$lockedParcel->unit}).",
                    'PARCEL_CAPACITY_EXCEEDED'
                );
            }

            $createdNumbers = [];
            foreach ($pieces as $piece) {
                if ($piece['area'] <= 0.0 || $piece['base_price'] <= 0.0) {
                    throw new BusinessRuleException("Plot {$piece['plot_number']} must have positive area and base price.", 'INVALID_PLOT_PIECE');
                }

                $duplicateInBatch = in_array($piece['plot_number'], $createdNumbers, true);
                $duplicateInDb = Plot::query()
                    ->where('project_id', $lockedParcel->project_id)
                    ->where('plot_number', $piece['plot_number'])
                    ->exists();

                if ($duplicateInBatch || $duplicateInDb) {
                    throw new BusinessRuleException("Plot number {$piece['plot_number']} already exists in this project.", 'DUPLICATE_PLOT_NUMBER');
                }

                Plot::query()->create([
                    'project_id' => $lockedParcel->project_id,
                    'land_parcel_id' => $lockedParcel->id,
                    'plot_number' => $piece['plot_number'],
                    'block_sector' => $piece['block_sector'],
                    'area' => $piece['area'],
                    'unit' => $lockedParcel->unit,
                    'width_ft' => $piece['width_ft'],
                    'length_ft' => $piece['length_ft'],
                    'facing' => $piece['facing'],
                    'is_corner' => $piece['is_corner'],
                    'front_road_width_ft' => $piece['front_road_width_ft'] ?? null,
                    'side_road_width_ft' => $piece['side_road_width_ft'] ?? null,
                    'base_price' => $piece['base_price'],
                    'premium_discount' => 0,
                    'status' => PlotStatus::Available,
                ]);

                $createdNumbers[] = $piece['plot_number'];
            }

            $this->recordAudit(
                action: 'LAND_PARCEL_SUBDIVIDED',
                entityType: LandParcel::class,
                entityId: $lockedParcel->id,
                after: [
                    'parcel_code' => $lockedParcel->parcel_code,
                    'created_count' => count($createdNumbers),
                    'created_plots' => $createdNumbers,
                    'total_area_carved' => $totalRequestedArea,
                    'remaining_area' => max(0.0, round($remaining - $totalRequestedArea, 2)),
                ],
                reason: 'Subdivided into '.count($createdNumbers)." plots by {$actor->name}",
            );

            return $this->ok(
                'Subdivided '.$lockedParcel->parcel_code.' into '.count($createdNumbers).' plots ('.implode(', ', array_slice($createdNumbers, 0, 5)).(count($createdNumbers) > 5 ? '...' : '').').',
                $lockedParcel->fresh(),
                201
            );
        });
    }

    /**
     * Break / split an existing Available oversized plot into smaller child plots while locking parent lineage.
     *
     * @param  array<int, array<string, mixed>>  $pieces
     */
    public function splitPlot(User $actor, Plot $plot, array $pieces, string $reason, float $internalRoadArea = 0.0): ServiceResult
    {
        if (! $actor->canAccess('module.plots.create') && ! $actor->canAccess('module.plots.edit')) {
            throw new UnauthorizedActionException('You do not have permission to split existing plots.');
        }

        return $this->runInTransaction(function () use ($actor, $plot, $pieces, $reason, $internalRoadArea): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);

            if ($locked->is_subdivided_parent) {
                throw new BusinessRuleException("Plot {$locked->plot_number} has already been subdivided.", 'ALREADY_SUBDIVIDED');
            }

            if ($locked->status !== PlotStatus::Available) {
                throw new BusinessRuleException("Only AVAILABLE plots can be split into smaller plots (current status: {$locked->status->label()}).", 'PLOT_NOT_AVAILABLE_FOR_SPLIT');
            }

            if ($locked->bookings()->exists()) {
                throw new BusinessRuleException("Plot {$locked->plot_number} has booking history and cannot be split.", 'PLOT_HAS_BOOKINGS');
            }

            if (count($pieces) < 2) {
                throw new BusinessRuleException('Splitting a plot requires at least 2 smaller plots.', 'MINIMUM_TWO_PIECES');
            }

            $normalizedPieces = [];
            $totalNewArea = 0.0;

            foreach ($pieces as $piece) {
                $num = strtoupper(trim((string) $piece['plot_number']));
                $area = round((float) $piece['area'], 2);
                $price = round((float) $piece['base_price'], 2);

                if ($num === '' || $area <= 0.0 || $price <= 0.0) {
                    throw new BusinessRuleException('Every subdivided plot must have a valid plot number, area, and price.', 'INVALID_SPLIT_PIECE');
                }

                $totalNewArea += $area;
                $normalizedPieces[] = [
                    'plot_number' => $num,
                    'area' => $area,
                    'width_ft' => isset($piece['width_ft']) && $piece['width_ft'] !== '' ? (float) $piece['width_ft'] : null,
                    'length_ft' => isset($piece['length_ft']) && $piece['length_ft'] !== '' ? (float) $piece['length_ft'] : null,
                    'facing' => $piece['facing'] ?? $locked->facing,
                    'is_corner' => (bool) ($piece['is_corner'] ?? false),
                    'front_road_width_ft' => isset($piece['front_road_width_ft']) && $piece['front_road_width_ft'] !== '' ? (float) $piece['front_road_width_ft'] : ($locked->front_road_width_ft ? (float) $locked->front_road_width_ft : null),
                    'side_road_width_ft' => isset($piece['side_road_width_ft']) && $piece['side_road_width_ft'] !== '' ? (float) $piece['side_road_width_ft'] : null,
                    'base_price' => $price,
                ];
            }

            $parentArea = (float) $locked->area;
            $roadArea = max(0.0, round($internalRoadArea, 2));
            if (round($totalNewArea + $roadArea, 2) > $parentArea + 0.01) {
                throw new BusinessRuleException(
                    "Combined child area + road ({$totalNewArea} + {$roadArea} {$locked->unit}) exceeds parent plot {$locked->plot_number} area ({$parentArea} {$locked->unit}).",
                    'SPLIT_AREA_EXCEEDED'
                );
            }

            $before = $locked->toArray();
            $locked->update([
                'status' => PlotStatus::Blocked,
                'is_subdivided_parent' => true,
            ]);

            $createdNames = [];
            foreach ($normalizedPieces as $child) {
                if (
                    in_array($child['plot_number'], $createdNames, true)
                    || Plot::query()->where('project_id', $locked->project_id)->where('plot_number', $child['plot_number'])->exists()
                ) {
                    throw new BusinessRuleException("Plot number {$child['plot_number']} already exists in this project.", 'DUPLICATE_PLOT_NUMBER');
                }

                Plot::query()->create([
                    'project_id' => $locked->project_id,
                    'land_parcel_id' => $locked->land_parcel_id,
                    'parent_plot_id' => $locked->id,
                    'plot_number' => $child['plot_number'],
                    'block_sector' => $locked->block_sector,
                    'area' => $child['area'],
                    'unit' => $locked->unit,
                    'width_ft' => $child['width_ft'],
                    'length_ft' => $child['length_ft'],
                    'facing' => $child['facing'],
                    'is_corner' => $child['is_corner'],
                    'front_road_width_ft' => $child['front_road_width_ft'],
                    'side_road_width_ft' => $child['side_road_width_ft'],
                    'base_price' => $child['base_price'],
                    'premium_discount' => 0,
                    'status' => PlotStatus::Available,
                ]);

                $createdNames[] = $child['plot_number'];
            }

            $this->recordAudit(
                action: 'PLOT_SUBDIVIDED',
                entityType: Plot::class,
                entityId: $locked->id,
                before: $before,
                after: [
                    'parent_plot' => $locked->plot_number,
                    'child_plots' => $createdNames,
                    'road_deducted_area' => $roadArea,
                    'reason' => $reason,
                ],
                reason: $reason ?: "Split by {$actor->name}",
            );

            return $this->ok("Plot {$locked->plot_number} broken into ".count($createdNames).' plots: '.implode(', ', $createdNames).'.', $locked);
        });
    }

    /**
     * Permanently delete a mistakenly created plot only when it is Vacant/Available
     * and has zero bookings, holds, child plots, or CRM lead links.
     */
    public function deletePlot(User $actor, Plot $plot): ServiceResult
    {
        if (! $actor->canAccess('module.plots.delete')) {
            throw new UnauthorizedActionException('You do not have permission to delete plots.');
        }

        return $this->runInTransaction(function () use ($actor, $plot): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);

            if ($locked->status !== PlotStatus::Available || $locked->held_by_associate_id !== null) {
                throw new BusinessRuleException(
                    "Plot {$locked->plot_number} cannot be deleted because its status is {$locked->status->label()}.",
                    'PLOT_NOT_DELETABLE',
                );
            }

            if ($locked->bookings()->exists()) {
                throw new BusinessRuleException(
                    "Plot {$locked->plot_number} cannot be deleted because it is linked to booking records.",
                    'PLOT_HAS_BOOKINGS',
                );
            }

            if ($locked->plotHolds()->exists()) {
                throw new BusinessRuleException(
                    "Plot {$locked->plot_number} cannot be deleted because it is linked to plot hold records.",
                    'PLOT_HAS_HOLDS',
                );
            }

            if ($locked->is_subdivided_parent || $locked->childPlots()->exists()) {
                throw new BusinessRuleException(
                    "Plot {$locked->plot_number} cannot be deleted because it has subdivided child plots.",
                    'PLOT_HAS_CHILDREN',
                );
            }

            if (Lead::query()->where('interested_plot_id', $locked->id)->exists()) {
                throw new BusinessRuleException(
                    "Plot {$locked->plot_number} cannot be deleted because it is linked to CRM leads.",
                    'PLOT_HAS_LEADS',
                );
            }

            $plotNumber = $locked->plot_number;
            $before = $locked->toArray();

            $locked->priceHistories()->delete();
            $locked->delete();

            $this->recordAudit(
                action: 'PLOT_DELETED',
                entityType: Plot::class,
                entityId: $plot->id,
                before: $before,
                reason: "Deleted mistakenly created plot {$plotNumber} by {$actor->name}",
            );

            return $this->ok("Plot {$plotNumber} deleted successfully.");
        });
    }
}
