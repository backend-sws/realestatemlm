<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\PlotStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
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
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can add plots.');
        }

        return $this->runInTransaction(function () use ($actor, $project, $data): ServiceResult {
            $plotNumber = strtoupper(trim($data['plot_number']));

            if (Plot::query()->where('project_id', $project->id)->where('plot_number', $plotNumber)->exists()) {
                throw new BusinessRuleException("Plot {$plotNumber} already exists in {$project->name}.", 'DUPLICATE_PLOT_NUMBER');
            }

            $plot = Plot::query()->create([
                'project_id' => $project->id,
                'plot_number' => $plotNumber,
                'area' => $data['area'],
                'unit' => $data['unit'] ?? 'sq.ft',
                'facing' => $data['facing'] ?? null,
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
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can adjust plot prices.');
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
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can update plots.');
        }

        return $this->runInTransaction(function () use ($actor, $plot, $data): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $before = $locked->toArray();
            $oldPrice = (float) $locked->base_price;
            $newPrice = (float) $data['base_price'];

            $locked->update([
                'area' => $data['area'],
                'unit' => $data['unit'],
                'facing' => $data['facing'] ?? null,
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
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager, UserRole::SalesAdmin)) {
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
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can change plot availability status.');
        }

        return $this->runInTransaction(function () use ($plot, $targetStatus, $reason): ServiceResult {
            $locked = Plot::query()->lockForUpdate()->findOrFail($plot->id);
            $before = ['status' => $locked->status->value];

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
}
