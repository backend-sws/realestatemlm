<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Project;
use App\Models\User;
use App\Support\ServiceResult;

class ProjectService extends BaseService
{
    /**
     * Create a new real estate project with configurable RERA metadata.
     *
     * @param  array<string, mixed>  $data
     */
    public function createProject(User $actor, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can create projects.');
        }

        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $code = strtoupper(trim($data['project_code']));

            if (Project::query()->where('project_code', $code)->exists()) {
                throw new BusinessRuleException("Project code '{$code}' already exists.", 'DUPLICATE_PROJECT_CODE');
            }

            $project = Project::query()->create([
                'project_code' => $code,
                'name' => trim($data['name']),
                'promoter_name' => $data['promoter_name'] ?? null,
                'location' => trim($data['location']),
                'map_pin' => $data['map_pin'] ?? null,
                'rera_number' => $data['rera_number'] ?? null,
                'rera_status' => $data['rera_status'] ?? 'PENDING_REVIEW',
                'status' => $data['status'] ?? 'ACTIVE',
                'is_featured_on_landing' => (bool) ($data['is_featured_on_landing'] ?? false),
                'cover_image_path' => $data['cover_image_path'] ?? 'images/plot-green-valley.jpg',
            ]);

            $this->recordAudit(
                action: 'PROJECT_CREATED',
                entityType: Project::class,
                entityId: $project->id,
                after: $project->toArray(),
                reason: "Project created by {$actor->name}",
            );

            return $this->ok("Project {$project->project_code} ({$project->name}) created.", $project, 201);
        });
    }

    /**
     * Toggle whether a project is showcased dynamically on the public Landing Page.
     */
    public function toggleFeatured(User $actor, Project $project): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can update featured projects.');
        }

        return $this->runInTransaction(function () use ($project): ServiceResult {
            $before = ['is_featured_on_landing' => $project->is_featured_on_landing];
            $project->update(['is_featured_on_landing' => ! $project->is_featured_on_landing]);

            $this->recordAudit(
                action: 'PROJECT_FEATURED_TOGGLED',
                entityType: Project::class,
                entityId: $project->id,
                before: $before,
                after: ['is_featured_on_landing' => $project->is_featured_on_landing],
            );

            return $this->ok("Landing showcase updated for {$project->name}.", $project);
        });
    }

    /**
     * Update project metadata, RERA fields, status, and landing showcase flag.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateProject(User $actor, Project $project, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::ProjectManager)) {
            throw new UnauthorizedActionException('Only Super Admin or Project Manager can update projects.');
        }

        return $this->runInTransaction(function () use ($actor, $project, $data): ServiceResult {
            $locked = Project::query()->lockForUpdate()->findOrFail($project->id);
            $before = $locked->toArray();

            $locked->update([
                'name' => trim($data['name']),
                'promoter_name' => $data['promoter_name'] ?? null,
                'location' => trim($data['location']),
                'map_pin' => $data['map_pin'] ?? null,
                'rera_number' => $data['rera_number'] ?? null,
                'rera_status' => $data['rera_status'],
                'status' => $data['status'],
                'is_featured_on_landing' => (bool) ($data['is_featured_on_landing'] ?? false),
            ]);

            $this->recordAudit(
                action: 'PROJECT_UPDATED',
                entityType: Project::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->fresh()->toArray(),
                reason: "Updated by {$actor->name}",
            );

            return $this->ok("Project {$locked->project_code} updated.", $locked);
        });
    }
}
