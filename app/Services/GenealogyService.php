<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateSponsorHistory;
use App\Models\User;
use App\Support\ServiceResult;
use App\Traits\PreventsCircularHierarchy;
use Illuminate\Support\Collection;

class GenealogyService extends BaseService
{
    use PreventsCircularHierarchy;

    /**
     * Build hierarchical sponsor tree nodes with direct/total descendant counts and search/filter support.
     *
     * @return array<string, mixed>
     */
    public function getTreePayload(?string $search = null, ?string $statusFilter = null, ?int $focusAssociateId = null): array
    {
        $allAssociates = Associate::query()
            ->with(['user', 'sponsor'])
            ->orderBy('id')
            ->get();

        $bySponsor = $allAssociates->groupBy('sponsor_id');
        $countsCache = [];

        $countDescendants = function (int $id) use (&$countDescendants, $bySponsor, &$countsCache): int {
            if (isset($countsCache[$id])) {
                return $countsCache[$id];
            }

            $children = $bySponsor->get($id, collect());
            $total = $children->count();
            foreach ($children as $child) {
                $total += $countDescendants($child->id);
            }

            return $countsCache[$id] = $total;
        };

        $searchTerm = $search !== null && trim($search) !== '' ? strtolower(trim($search)) : null;

        $matchesFilter = static function (Associate $associate) use ($searchTerm, $statusFilter): bool {
            if ($statusFilter !== null && $statusFilter !== '' && $associate->kyc_status->value !== $statusFilter && $associate->status !== $statusFilter) {
                return false;
            }

            if ($searchTerm === null) {
                return true;
            }

            return str_contains(strtolower($associate->associate_code), $searchTerm)
                || str_contains(strtolower($associate->referral_code), $searchTerm)
                || str_contains(strtolower((string) $associate->user?->name), $searchTerm)
                || str_contains(strtolower((string) $associate->user?->mobile), $searchTerm);
        };

        $buildNode = function (Associate $associate, int $depth = 0) use (&$buildNode, $bySponsor, $countDescendants): array {
            $children = $bySponsor->get($associate->id, collect());

            return [
                'associate' => $associate,
                'depth' => $depth,
                'direct_count' => $children->count(),
                'total_team_count' => $countDescendants($associate->id),
                'children' => $depth < 8
                    ? $children->map(fn (Associate $child): array => $buildNode($child, $depth + 1))->values()->all()
                    : [],
            ];
        };

        if ($focusAssociateId !== null) {
            $roots = $allAssociates->where('id', $focusAssociateId);
        } elseif ($searchTerm !== null || ($statusFilter !== null && $statusFilter !== '')) {
            $roots = $allAssociates->filter($matchesFilter);
        } else {
            $roots = $bySponsor->get(null, collect());
        }

        /** @var Collection<int, array<string, mixed>> $tree */
        $tree = $roots->map(fn (Associate $root): array => $buildNode($root))->values();

        return [
            'tree' => $tree,
            'allAssociates' => $allAssociates,
            'totalCount' => $allAssociates->count(),
        ];
    }

    /**
     * Super Admin sponsor override with strict circular hierarchy guard and mandatory audit trail (A03).
     */
    public function changeSponsor(User $actor, Associate $associate, ?int $newSponsorId, string $reason): ServiceResult
    {
        if (! $actor->hasRole(UserRole::SuperAdmin)) {
            throw new UnauthorizedActionException('Only Super Admin can modify sponsor hierarchy.');
        }

        return $this->runInTransaction(function () use ($actor, $associate, $newSponsorId, $reason): ServiceResult {
            $associateLocked = Associate::query()->lockForUpdate()->findOrFail($associate->id);

            if ($newSponsorId !== null) {
                $newSponsor = Associate::query()->find($newSponsorId);
                if ($newSponsor === null || ! $newSponsor->isActive()) {
                    throw new BusinessRuleException('Target sponsor must exist and be active.', 'INVALID_SPONSOR');
                }
            }

            $this->assertNoCircularHierarchy(
                $associateLocked->id,
                $newSponsorId,
                static fn (int $id): ?int => Associate::query()->whereKey($id)->value('sponsor_id'),
            );

            $previousSponsorId = $associateLocked->sponsor_id;
            if ($previousSponsorId === $newSponsorId) {
                return $this->ok('Sponsor unchanged.');
            }

            $associateLocked->update(['sponsor_id' => $newSponsorId]);

            AssociateSponsorHistory::query()->create([
                'associate_id' => $associateLocked->id,
                'previous_sponsor_id' => $previousSponsorId,
                'new_sponsor_id' => $newSponsorId,
                'changed_by' => $actor->id,
                'approved_by' => $actor->id,
                'reason' => $reason,
            ]);

            $this->recordAudit(
                action: 'SPONSOR_CHANGED',
                entityType: Associate::class,
                entityId: $associateLocked->id,
                before: ['sponsor_id' => $previousSponsorId],
                after: ['sponsor_id' => $newSponsorId],
                reason: $reason,
            );

            return $this->ok("Sponsor updated for {$associateLocked->associate_code} with audit log.", $associateLocked);
        });
    }
}
