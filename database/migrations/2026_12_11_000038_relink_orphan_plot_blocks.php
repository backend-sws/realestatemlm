<?php

declare(strict_types=1);

use App\Models\ProjectBlock;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        ProjectBlock::relinkOrphanPlots();
    }

    public function down(): void
    {
        // Non-destructive data repair; nothing to revert.
    }
};
