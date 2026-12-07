<?php

declare(strict_types=1);

namespace App\Enums;

enum SelfTargetMode: string
{
    case RankUpgradeGate = 'rank_upgrade_gate';
    case RewardOnlyGate = 'reward_only_gate';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::RankUpgradeGate => 'Rank Upgrade Gate',
            self::RewardOnlyGate => 'Reward Only Gate',
            self::Both => 'Both Rank Upgrade & Reward Gate',
        };
    }
}
