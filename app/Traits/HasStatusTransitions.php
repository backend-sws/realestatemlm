<?php

declare(strict_types=1);

namespace App\Traits;

use App\Exceptions\BusinessRuleException;
use BackedEnum;

trait HasStatusTransitions
{
    /**
     * Assert that a status transition is allowed before mutating state.
     *
     * @param  array<int, BackedEnum>  $allowedTargets
     */
    protected function assertCanTransition(
        BackedEnum $currentStatus,
        BackedEnum $targetStatus,
        array $allowedTargets,
        string $entityLabel = 'Record',
    ): void {
        if ($currentStatus === $targetStatus) {
            return;
        }

        if (! in_array($targetStatus, $allowedTargets, true)) {
            throw new BusinessRuleException(
                "{$entityLabel} cannot transition from {$currentStatus->value} to {$targetStatus->value}.",
                'INVALID_STATUS_TRANSITION',
            );
        }
    }
}
