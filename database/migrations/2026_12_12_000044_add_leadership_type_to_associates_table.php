<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('associates', 'leadership_type')) {
            Schema::table('associates', function (Blueprint $table): void {
                $table->string('leadership_type', 30)->nullable()->after('rank_slab_id');
                $table->index('leadership_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('associates', 'leadership_type')) {
            Schema::table('associates', function (Blueprint $table): void {
                $table->dropIndex(['leadership_type']);
                $table->dropColumn('leadership_type');
            });
        }
    }
};
