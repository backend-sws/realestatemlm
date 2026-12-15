<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Exceptions\UnauthorizedActionException;
use App\Models\Associate;
use App\Models\AssociateBusinessLedger;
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

        $businessByAssociate = AssociateBusinessLedger::query()
            ->selectRaw('associate_id, COALESCE(SUM(self_business_delta), 0) + COALESCE(SUM(group_business_delta), 0) as total_business')
            ->groupBy('associate_id')
            ->pluck('total_business', 'associate_id');

        $threeMonthsCutoff = now()->subMonths(3);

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

        $buildNode = function (Associate $associate, int $depth = 0, array $visited = []) use (&$buildNode, $bySponsor, $countDescendants, $businessByAssociate, $threeMonthsCutoff): array {
            $visited[$associate->id] = true;
            $children = $bySponsor->get($associate->id, collect())
                ->reject(static fn (Associate $child): bool => isset($visited[$child->id]));
            $totalBusiness = round((float) ($businessByAssociate->get($associate->id, 0) ?? 0), 2);
            $joinedAt = $associate->activated_at ?? $associate->created_at;
            $isInactiveRed = ! $associate->isLeadershipAccount()
                && $joinedAt !== null
                && $joinedAt->lte($threeMonthsCutoff)
                && $totalBusiness <= 0.0;

            return [
                'associate' => $associate,
                'depth' => $depth,
                'direct_count' => $children->count(),
                'total_team_count' => $countDescendants($associate->id),
                'total_business' => $totalBusiness,
                'is_inactive_red' => $isInactiveRed,
                'children' => $children
                    ->map(fn (Associate $child): array => $buildNode($child, $depth + 1, $visited))
                    ->values()
                    ->all(),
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

        $serializeNode = function (array $node) use (&$serializeNode): array {
            /** @var Associate $assoc */
            $assoc = $node['associate'];

            return [
                'id' => $assoc->id,
                'associate_code' => $assoc->associate_code,
                'name' => $assoc->user?->name ?? 'Associate',
                'sponsor_code' => $assoc->sponsor?->associate_code ?? 'Root',
                'depth' => $node['depth'],
                'kyc_status' => $assoc->kyc_status->label(),
                'status' => $assoc->status,
                'direct_count' => $node['direct_count'],
                'total_team_count' => $node['total_team_count'],
                'total_business' => $node['total_business'],
                'is_inactive_red' => $node['is_inactive_red'],
                'joined_at' => $assoc->created_at?->format('d M Y') ?? '—',
                'profile_url' => route('admin.associates.show', $assoc),
                'children' => array_map($serializeNode, $node['children']),
            ];
        };

        $canvasRoots = $tree->map($serializeNode)->values()->all();

        return [
            'tree' => $tree,
            'canvasRoots' => $canvasRoots,
            'allAssociates' => $allAssociates,
            'totalCount' => $allAssociates->count(),
        ];
    }

    /**
     * Super Admin sponsor override with strict circular hierarchy guard and mandatory audit trail (A03).
     */
    public function changeSponsor(User $actor, Associate $associate, ?int $newSponsorId, string $reason): ServiceResult
    {
        if (! $actor->canAccess('module.associates.edit')) {
            throw new UnauthorizedActionException('You do not have permission to modify sponsor hierarchy.');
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
