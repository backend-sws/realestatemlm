<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Lead;
use App\Models\SiteVisit;
use App\Models\User;
use App\Support\ServiceResult;

class SiteVisitService extends BaseService
{
    /**
     * Schedule a site visit for a lead and project.
     *
     * @param  array<string, mixed>  $data
     */
    public function scheduleVisit(User $actor, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::Associate) && ! $actor->canAccess('module.leads.create')) {
            throw new UnauthorizedActionException('You do not have permission to schedule site visits.');
        }

        return $this->runInTransaction(function () use ($data): ServiceResult {
            $lead = Lead::query()->findOrFail($data['lead_id']);

            $visit = SiteVisit::query()->create([
                'lead_id' => $lead->id,
                'project_id' => $data['project_id'],
                'plot_options' => $data['plot_options'] ?? [],
                'assigned_associate_id' => $data['assigned_associate_id'] ?? $lead->owner_associate_id,
                'scheduled_at' => $data['scheduled_at'],
                'outcome' => 'SCHEDULED',
                'notes' => $data['notes'] ?? null,
            ]);

            if (in_array($lead->status, ['NEW', 'CONTACTED'], true)) {
                $lead->update(['status' => 'SITE_VISIT_SCHEDULED']);
            }

            $this->recordAudit('SITE_VISIT_SCHEDULED', SiteVisit::class, $visit->id, after: $visit->toArray());

            return $this->ok('Site visit scheduled.', $visit, 201);
        });
    }

    public function updateOutcome(User $actor, SiteVisit $visit, string $outcome, ?string $notes = null): ServiceResult
    {
        if (! $actor->hasRole(UserRole::Associate) && ! $actor->canAccess('module.leads.edit')) {
            throw new UnauthorizedActionException('You do not have permission to update site visit outcomes.');
        }

        return $this->runInTransaction(function () use ($visit, $outcome, $notes): ServiceResult {
            $before = $visit->only(['outcome', 'notes']);
            $visit->update([
                'outcome' => $outcome,
                'notes' => $notes ?? $visit->notes,
            ]);

            $this->recordAudit('SITE_VISIT_UPDATED', SiteVisit::class, $visit->id, before: $before, after: $visit->only(['outcome', 'notes']));

            return $this->ok("Site visit outcome updated to {$outcome}.", $visit);
        });
    }
}
