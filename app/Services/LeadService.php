<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\LandingInquiry;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\NormalizesContact;

class LeadService extends BaseService
{
    use NormalizesContact;

    /**
     * Create a lead with normalized mobile/email duplicate detection (A04).
     *
     * @param  array<string, mixed>  $data
     */
    public function createLead(User $actor, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::Associate)) {
            throw new UnauthorizedActionException('You do not have permission to create leads.');
        }

        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email'] ?? null);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            $existingActive = Lead::query()
                ->whereNotIn('status', ['CLOSED'])
                ->where(function ($query) use ($normalizedMobile, $normalizedEmail): void {
                    $query->where('normalized_mobile', $normalizedMobile);
                    if ($normalizedEmail !== null) {
                        $query->orWhere('normalized_email', $normalizedEmail);
                    }
                })
                ->orderBy('id')
                ->first();

            $isDuplicate = $existingActive !== null;

            $lead = Lead::query()->create([
                'name' => trim($data['name']),
                'mobile' => trim($data['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'email' => $normalizedEmail,
                'normalized_email' => $normalizedEmail,
                'city' => $data['city'] ?? null,
                'budget' => $data['budget'] ?? null,
                'source' => $data['source'] ?? 'DIRECT',
                'consent_given' => (bool) ($data['consent_given'] ?? true),
                'interested_project_id' => $data['interested_project_id'] ?? null,
                'interested_plot_id' => $data['interested_plot_id'] ?? null,
                'owner_associate_id' => $data['owner_associate_id'] ?? $actor->associate?->id,
                'status' => $isDuplicate ? 'DUPLICATE_PENDING' : 'NEW',
                'duplicate_of_lead_id' => $existingActive?->id,
                'first_touch_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->recordAudit(
                action: $isDuplicate ? 'LEAD_DUPLICATE_FLAGGED' : 'LEAD_CREATED',
                entityType: Lead::class,
                entityId: $lead->id,
                after: [
                    'normalized_mobile' => $normalizedMobile,
                    'status' => $lead->status,
                    'duplicate_of_lead_id' => $existingActive?->id,
                ],
                reason: $isDuplicate ? 'Duplicate mobile/email detected; awaiting Sales Admin conflict resolution.' : null,
            );

            $message = $isDuplicate
                ? "Duplicate mobile/email detected against Lead #{$existingActive->id}. Flagged for Admin conflict resolution."
                : "Lead '{$lead->name}' created and assigned.";

            return $this->ok($message, $lead, 201);
        });
    }

    /**
     * Update lead contact info, owner associate, project interest, and status.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateLead(User $actor, Lead $lead, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin or Sales Admin can update leads.');
        }

        return $this->runInTransaction(function () use ($lead, $data): ServiceResult {
            $locked = Lead::query()->lockForUpdate()->findOrFail($lead->id);
            $before = $locked->toArray();

            $normalizedMobile = $this->normalizeMobile($data['mobile']);
            $normalizedEmail = $this->normalizeEmail($data['email'] ?? null);

            if ($normalizedMobile === null || strlen($normalizedMobile) !== 10) {
                throw new BusinessRuleException('Enter a valid 10-digit Indian mobile number.', 'INVALID_MOBILE');
            }

            $locked->update([
                'name' => trim($data['name']),
                'mobile' => trim($data['mobile']),
                'normalized_mobile' => $normalizedMobile,
                'email' => $normalizedEmail,
                'normalized_email' => $normalizedEmail,
                'city' => $data['city'] ?? null,
                'budget' => $data['budget'] ?? null,
                'source' => $data['source'],
                'interested_project_id' => $data['interested_project_id'] ?? null,
                'owner_associate_id' => $data['owner_associate_id'] ?? null,
                'status' => $data['status'],
            ]);

            $this->recordAudit(
                action: 'LEAD_UPDATED',
                entityType: Lead::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->fresh()->toArray(),
            );

            return $this->ok("Lead #{$locked->id} ({$locked->name}) updated.", $locked);
        });
    }

    /**
     * Resolve a duplicate lead conflict by assigning or confirming lead owner (A04).
     */
    public function resolveDuplicate(User $actor, Lead $duplicateLead, ?int $winningAssociateId, string $decision, string $notes): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin or Sales Admin can resolve lead duplicate conflicts.');
        }

        return $this->runInTransaction(function () use ($actor, $duplicateLead, $winningAssociateId, $decision, $notes): ServiceResult {
            $locked = Lead::query()->lockForUpdate()->findOrFail($duplicateLead->id);
            $before = $locked->only(['status', 'owner_associate_id', 'duplicate_of_lead_id']);

            if ($decision === 'MERGE_CLOSE') {
                $locked->update([
                    'status' => 'CLOSED',
                    'conflict_resolved_by' => $actor->id,
                    'resolution_notes' => $notes,
                ]);
            } else {
                $locked->update([
                    'status' => 'CONTACTED',
                    'owner_associate_id' => $winningAssociateId ?? $locked->owner_associate_id,
                    'conflict_resolved_by' => $actor->id,
                    'resolution_notes' => $notes,
                ]);
            }

            $this->recordAudit(
                action: 'LEAD_DUPLICATE_RESOLVED',
                entityType: Lead::class,
                entityId: $locked->id,
                before: $before,
                after: $locked->only(['status', 'owner_associate_id', 'resolution_notes']),
                reason: $notes,
            );

            return $this->ok("Duplicate lead #{$locked->id} resolved ({$decision}).", $locked);
        });
    }

    public function addActivity(User $actor, Lead $lead, string $channel, string $notes, ?string $nextFollowUpAt = null): ServiceResult
    {
        return $this->runInTransaction(function () use ($actor, $lead, $channel, $notes, $nextFollowUpAt): ServiceResult {
            $activity = LeadActivity::query()->create([
                'lead_id' => $lead->id,
                'actor_id' => $actor->id,
                'channel' => $channel,
                'notes' => $notes,
                'next_follow_up_at' => $nextFollowUpAt,
            ]);

            if ($lead->status === 'NEW') {
                $lead->update(['status' => 'CONTACTED']);
            }

            return $this->ok('Follow-up activity recorded.', $activity, 201);
        });
    }

    public function convertInquiryToLead(User $actor, LandingInquiry $inquiry, ?int $ownerAssociateId = null): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin or Sales Admin can convert landing inquiries.');
        }

        if ($inquiry->converted_lead_id !== null) {
            throw new BusinessRuleException("Inquiry #{$inquiry->id} has already been converted to Lead #{$inquiry->converted_lead_id}.", 'ALREADY_CONVERTED');
        }

        $result = $this->createLead($actor, [
            'name' => $inquiry->full_name,
            'mobile' => $inquiry->mobile,
            'source' => 'LANDING_INQUIRY',
            'owner_associate_id' => $ownerAssociateId,
        ]);

        /** @var Lead $lead */
        $lead = $result->data;

        $inquiry->update([
            'status' => 'CONVERTED',
            'converted_lead_id' => $lead->id,
        ]);

        return $this->ok("Inquiry converted to Lead #{$lead->id} ({$lead->status}).", $lead, 201);
    }
}
