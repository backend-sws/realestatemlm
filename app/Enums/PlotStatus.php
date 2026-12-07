<?php

declare(strict_types=1);

namespace App\Enums;

enum PlotStatus: string
{
    case Available = 'AVAILABLE';
    case Held = 'HELD';
    case Booked = 'BOOKED';
    case PartiallyPaid = 'PARTIALLY_PAID';
    case FullyPaid = 'FULLY_PAID';
    case RegistryPending = 'REGISTRY_PENDING';
    case SoldRegistered = 'SOLD_REGISTERED';
    case Cancelled = 'CANCELLED';
    case Refunded = 'REFUNDED';
    case Blocked = 'BLOCKED';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Held => 'Held',
            self::Booked => 'Booked',
            self::PartiallyPaid => 'Partially Paid',
            self::FullyPaid => 'Fully Paid',
            self::RegistryPending => 'Registry Pending',
            self::SoldRegistered => 'Sold / Registered',
            self::Cancelled => 'Cancelled',
            self::Refunded => 'Refunded',
            self::Blocked => 'Blocked',
        };
    }

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Available => [self::Held, self::Booked, self::Blocked],
            self::Held => [self::Available, self::Booked, self::Blocked],
            self::Booked => [self::PartiallyPaid, self::FullyPaid, self::Cancelled, self::Blocked],
            self::PartiallyPaid => [self::FullyPaid, self::RegistryPending, self::Cancelled, self::Refunded],
            self::FullyPaid => [self::RegistryPending, self::SoldRegistered, self::Cancelled, self::Refunded],
            self::RegistryPending => [self::SoldRegistered, self::Cancelled, self::Refunded],
            self::SoldRegistered => [self::Refunded],
            self::Cancelled => [self::Available, self::Blocked],
            self::Refunded => [self::Available, self::Blocked],
            self::Blocked => [self::Available],
        };
    }
}
