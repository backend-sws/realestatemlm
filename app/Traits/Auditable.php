<?php

declare(strict_types=1);

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

trait Auditable
{
    /**
     * Record a structured audit trail entry for sensitive state, hierarchy, or financial changes.
     *
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     * @param  array<string, mixed>  $meta
     */
    protected function recordAudit(
        string $action,
        string $entityType,
        int|string $entityId,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
        array $meta = [],
    ): void {
        $payload = [
            'actor_id' => Auth::id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => (string) $entityId,
            'before_state' => $before,
            'after_state' => $after,
            'reason' => $reason,
            'ip_address' => request()?->ip(),
            'user_agent' => request()?->userAgent(),
            'meta' => $meta,
        ];

        Log::channel('daily')->info("AUDIT:{$action}", $payload);

        if (class_exists(AuditLog::class) && Schema::hasTable('audit_logs')) {
            AuditLog::query()->create([
                'actor_id' => $payload['actor_id'],
                'action' => $payload['action'],
                'entity_type' => $payload['entity_type'],
                'entity_id' => $payload['entity_id'],
                'before_state' => $payload['before_state'],
                'after_state' => $payload['after_state'],
                'reason' => $payload['reason'],
                'ip_address' => $payload['ip_address'],
                'user_agent' => $payload['user_agent'],
            ]);
        }
    }
}
