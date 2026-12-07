<?php

declare(strict_types=1);

namespace App\Traits;

use App\Exceptions\BusinessRuleException;

trait PreventsCircularHierarchy
{
    /**
     * Ensure assigning $candidateSponsorId to $associateId does not create self-sponsorship or a cycle.
     *
     * @param  callable(int): ?int  $resolveSponsorId  Given an associate ID, returns its sponsor ID or null.
     */
    protected function assertNoCircularHierarchy(
        int $associateId,
        ?int $candidateSponsorId,
        callable $resolveSponsorId,
        int $maxDepth = 100,
    ): void {
        if ($candidateSponsorId === null) {
            return;
        }

        if ($associateId === $candidateSponsorId) {
            throw new BusinessRuleException(
                'An associate cannot sponsor themselves.',
                'SELF_SPONSORSHIP_BLOCKED',
            );
        }

        $visited = [$associateId => true];
        $cursor = $candidateSponsorId;
        $depth = 0;

        while ($cursor !== null) {
            if (isset($visited[$cursor])) {
                throw new BusinessRuleException(
                    'Circular sponsor hierarchy detected and blocked.',
                    'CIRCULAR_HIERARCHY_BLOCKED',
                );
            }

            $visited[$cursor] = true;
            $depth++;

            if ($depth > $maxDepth) {
                throw new BusinessRuleException(
                    'Sponsor hierarchy exceeded maximum traversal depth.',
                    'HIERARCHY_DEPTH_EXCEEDED',
                );
            }

            $cursor = $resolveSponsorId($cursor);
        }
    }
}
