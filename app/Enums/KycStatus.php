<?php

declare(strict_types=1);

namespace App\Enums;

enum KycStatus: string
{
    case Pending = 'PENDING';
    case Submitted = 'SUBMITTED';
    case Verified = 'VERIFIED';
    case Rejected = 'REJECTED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Submitted => 'Submitted',
            self::Verified => 'Verified',
            self::Rejected => 'Rejected',
        };
    }
}
