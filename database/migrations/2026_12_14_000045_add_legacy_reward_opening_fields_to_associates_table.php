<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            if (! Schema::hasColumn('associates', 'legacy_self_business')) {
                $table->decimal('legacy_self_business', 15, 2)->default(0)->after('rank_slab_id');
            }
            if (! Schema::hasColumn('associates', 'legacy_group_business')) {
                $table->decimal('legacy_group_business', 15, 2)->default(0)->after('legacy_self_business');
            }
            if (! Schema::hasColumn('associates', 'reward_starting_rank_level')) {
                $table->unsignedInteger('reward_starting_rank_level')->nullable()->after('legacy_group_business');
            }
        });
    }

    public function down(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            $columns = [];
            foreach (['legacy_self_business', 'legacy_group_business', 'reward_starting_rank_level'] as $col) {
                if (Schema::hasColumn('associates', $col)) {
                    $columns[] = $col;
                }
            }
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
