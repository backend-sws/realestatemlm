<?php

declare(strict_types=1);

namespace App\Enums;

enum IncomeType: string
{
    case Direct = 'DIRECT';
    case Team = 'TEAM';
    case Reversal = 'REVERSAL';
    case Adjustment = 'ADJUSTMENT';

    public function label(): string
    {
        return match ($this) {
            self::Direct => 'Direct Income',
            self::Team => 'Team Income',
            self::Reversal => 'Reversal',
            self::Adjustment => 'Adjustment',
        };
    }
}
