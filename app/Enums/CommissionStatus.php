<?php

declare(strict_types=1);

namespace App\Enums;

enum CommissionStatus: string
{
    case Pending = 'PENDING';
    case Eligible = 'ELIGIBLE';
    case Approved = 'APPROVED';
    case Payable = 'PAYABLE';
    case Paid = 'PAID';
    case Failed = 'FAILED';
    case OnHold = 'ON_HOLD';
    case Reversed = 'REVERSED';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Eligible => 'Eligible',
            self::Approved => 'Approved',
            self::Payable => 'Payable',
            self::Paid => 'Paid',
            self::Failed => 'Failed',
            self::OnHold => 'On Hold',
            self::Reversed => 'Reversed',
        };
    }
}
