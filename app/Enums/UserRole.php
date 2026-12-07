<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case SalesAdmin = 'sales_admin';
    case ProjectManager = 'project_manager';
    case FinanceAdmin = 'finance_admin';
    case Associate = 'associate';
    case Customer = 'customer';
    case Auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::SalesAdmin => 'Sales Admin',
            self::ProjectManager => 'Project Manager',
            self::FinanceAdmin => 'Finance Admin',
            self::Associate => 'Associate',
            self::Customer => 'Customer (Buyer)',
            self::Auditor => 'Auditor (Read-Only)',
        };
    }

    public function isStaff(): bool
    {
        return ! in_array($this, [self::Associate, self::Customer], true);
    }
}
