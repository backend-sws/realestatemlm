<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Announcement;
use App\Models\Associate;
use App\Models\SupportTicket;
use App\Models\User;
use App\Support\ServiceResult;

class SupportAndAnnouncementService extends BaseService
{
    /**
     * Publish an announcement to the Associate Portal.
     *
     * @param  array<string, mixed>  $data
     */
    public function publishAnnouncement(User $actor, array $data): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('You do not have permission to publish announcements.');
        }

        return $this->runInTransaction(function () use ($actor, $data): ServiceResult {
            $announcement = Announcement::query()->create([
                'title' => trim((string) $data['title']),
                'body' => trim((string) $data['body']),
                'category' => strtoupper(trim((string) ($data['category'] ?? 'GENERAL'))),
                'is_pinned' => (bool) ($data['is_pinned'] ?? false),
                'is_active' => true,
                'published_at' => now(),
                'created_by' => $actor->id,
            ]);

            $this->recordAudit(
                action: 'ANNOUNCEMENT_PUBLISHED',
                entityType: Announcement::class,
                entityId: $announcement->id,
                after: $announcement->toArray(),
            );

            return $this->ok('Announcement published to Associate Portal.', $announcement, 201);
        });
    }

    public function toggleAnnouncement(User $actor, Announcement $announcement): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('You do not have permission to toggle announcements.');
        }

        $announcement->update(['is_active' => ! $announcement->is_active]);

        return $this->ok('Announcement visibility updated.', $announcement->fresh());
    }

    /**
     * Raise a support ticket from the authenticated associate.
     *
     * @param  array<string, mixed>  $data
     */
    public function createTicket(User $actor, Associate $associate, array $data): ServiceResult
    {
        if ($actor->id !== $associate->user_id && ! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('You cannot create a ticket on behalf of another associate.');
        }

        return $this->runInTransaction(function () use ($associate, $data): ServiceResult {
            $ticketNumber = 'TKT-'.now()->format('ymd').'-'.strtoupper(substr(uniqid(), -4));

            $ticket = SupportTicket::query()->create([
                'ticket_number' => $ticketNumber,
                'associate_id' => $associate->id,
                'category' => strtoupper(trim((string) ($data['category'] ?? 'GENERAL'))),
                'subject' => trim((string) $data['subject']),
                'message' => trim((string) $data['message']),
                'status' => 'OPEN',
            ]);

            $this->recordAudit(
                action: 'SUPPORT_TICKET_OPENED',
                entityType: SupportTicket::class,
                entityId: $ticket->id,
                after: $ticket->only(['ticket_number', 'category', 'subject']),
            );

            return $this->ok("Support ticket {$ticketNumber} raised.", $ticket, 201);
        });
    }

    /**
     * Reply and update status on an associate support ticket (Staff / Admin).
     */
    public function replyTicket(User $actor, SupportTicket $ticket, string $status, string $reply): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin, UserRole::SalesAdmin, UserRole::FinanceAdmin)) {
            throw new UnauthorizedActionException('Only authorized staff can respond to support tickets.');
        }

        return $this->runInTransaction(function () use ($actor, $ticket, $status, $reply): ServiceResult {
            $targetStatus = strtoupper($status);
            $before = $ticket->only(['status', 'admin_reply']);

            $ticket->update([
                'status' => $targetStatus,
                'admin_reply' => trim($reply),
                'resolved_by' => in_array($targetStatus, ['RESOLVED', 'CLOSED'], true) ? $actor->id : $ticket->resolved_by,
                'resolved_at' => in_array($targetStatus, ['RESOLVED', 'CLOSED'], true) ? now() : $ticket->resolved_at,
            ]);

            $this->recordAudit(
                action: 'SUPPORT_TICKET_UPDATED',
                entityType: SupportTicket::class,
                entityId: $ticket->id,
                before: $before,
                after: $ticket->only(['status', 'admin_reply']),
            );

            return $this->ok("Ticket {$ticket->ticket_number} updated ({$targetStatus}).", $ticket->fresh());
        });
    }
}
