<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('associates', function (Blueprint $table): void {
            if (! Schema::hasColumn('associates', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->default(5.00)->after('rank_slab_id');
            }
        });

        Schema::table('projects', function (Blueprint $table): void {
            if (! Schema::hasColumn('projects', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->nullable()->after('status');
            }
        });

        Schema::table('plots', function (Blueprint $table): void {
            if (! Schema::hasColumn('plots', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->nullable()->after('base_price');
            }
        });

        Schema::table('bookings', function (Blueprint $table): void {
            if (! Schema::hasColumn('bookings', 'commission_rate')) {
                $table->decimal('commission_rate', 5, 2)->nullable()->after('discount_amount');
            }
        });

        Schema::table('company_settings', function (Blueprint $table): void {
            if (! Schema::hasColumn('company_settings', 'default_commission_rate')) {
                $table->decimal('default_commission_rate', 5, 2)->default(5.00)->after('max_commission_cap');
            }
        });

        // Backfill existing associates that pointed to a RankSlab so they keep their configured rate
        if (Schema::hasTable('rank_slabs') && Schema::hasColumn('associates', 'rank_slab_id')) {
            $slabRates = DB::table('rank_slabs')->pluck('commission_rate', 'id');
            $associates = DB::table('associates')->whereNotNull('rank_slab_id')->get(['id', 'rank_slab_id']);
            foreach ($associates as $assoc) {
                $rate = $slabRates->get($assoc->rank_slab_id);
                if ($rate !== null) {
                    DB::table('associates')->where('id', $assoc->id)->update(['commission_rate' => (float) $rate]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table): void {
            if (Schema::hasColumn('company_settings', 'default_commission_rate')) {
                $table->dropColumn('default_commission_rate');
            }
        });

        Schema::table('bookings', function (Blueprint $table): void {
            if (Schema::hasColumn('bookings', 'commission_rate')) {
                $table->dropColumn('commission_rate');
            }
        });

        Schema::table('plots', function (Blueprint $table): void {
            if (Schema::hasColumn('plots', 'commission_rate')) {
                $table->dropColumn('commission_rate');
            }
        });

        Schema::table('projects', function (Blueprint $table): void {
            if (Schema::hasColumn('projects', 'commission_rate')) {
                $table->dropColumn('commission_rate');
            }
        });

        Schema::table('associates', function (Blueprint $table): void {
            if (Schema::hasColumn('associates', 'commission_rate')) {
                $table->dropColumn('commission_rate');
            }
        });
    }
};
