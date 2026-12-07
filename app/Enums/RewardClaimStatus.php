<?php

declare(strict_types=1);

namespace App\Enums;

enum RewardClaimStatus: string
{
    case Locked = 'LOCKED';
    case Eligible = 'ELIGIBLE';
    case Approved = 'APPROVED';
    case Ordered = 'ORDERED';
    case Delivered = 'DELIVERED';
    case RejectedOnHold = 'REJECTED_ON_HOLD';

    public function label(): string
    {
        return match ($this) {
            self::Locked => 'Locked',
            self::Eligible => 'Eligible',
            self::Approved => 'Approved',
            self::Ordered => 'Ordered',
            self::Delivered => 'Delivered',
            self::RejectedOnHold => 'Rejected / On Hold',
        };
    }
}
