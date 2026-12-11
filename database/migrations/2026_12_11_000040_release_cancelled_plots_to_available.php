<?php

declare(strict_types=1);

use App\Enums\PlotStatus;
use App\Models\Plot;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        Plot::query()
            ->whereIn('status', [PlotStatus::Cancelled->value, PlotStatus::Refunded->value])
            ->where('is_subdivided_parent', false)
            ->whereDoesntHave('bookings', fn ($q) => $q->whereNull('cancelled_at'))
            ->update([
                'status' => PlotStatus::Available->value,
                'held_by_associate_id' => null,
                'hold_expires_at' => null,
            ]);
    }

    public function down(): void
    {
        // Data repair; nothing to revert.
    }
};
