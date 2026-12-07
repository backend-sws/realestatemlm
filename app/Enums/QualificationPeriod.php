<?php

declare(strict_types=1);

namespace App\Enums;

enum QualificationPeriod: string
{
    case Lifetime = 'lifetime';
    case FinancialYear = 'financial_year';
    case CalendarYear = 'calendar_year';
    case Rolling12Months = 'rolling_12_months';

    public function label(): string
    {
        return match ($this) {
            self::Lifetime => 'Lifetime Cumulative',
            self::FinancialYear => 'Financial Year (Apr–Mar)',
            self::CalendarYear => 'Calendar Year (Jan–Dec)',
            self::Rolling12Months => 'Rolling 12 Months',
        };
    }
}
