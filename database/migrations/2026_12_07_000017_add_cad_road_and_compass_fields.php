<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('land_parcels', function (Blueprint $table): void {
            $table->decimal('width_ft', 8, 2)->nullable()->after('road_common_area');
            $table->decimal('length_ft', 8, 2)->nullable()->after('width_ft');
            $table->string('front_road_name', 100)->nullable()->after('facing_default');
            $table->decimal('front_road_width_ft', 6, 2)->nullable()->after('front_road_name');
            $table->string('north_boundary', 100)->nullable()->after('front_road_width_ft');
            $table->string('east_boundary', 100)->nullable()->after('north_boundary');
            $table->string('south_boundary', 100)->nullable()->after('east_boundary');
            $table->string('west_boundary', 100)->nullable()->after('south_boundary');
        });

        Schema::table('plots', function (Blueprint $table): void {
            $table->decimal('front_road_width_ft', 6, 2)->nullable()->after('is_corner');
            $table->decimal('side_road_width_ft', 6, 2)->nullable()->after('front_road_width_ft');
        });
    }

    public function down(): void
    {
        Schema::table('plots', function (Blueprint $table): void {
            $table->dropColumn(['front_road_width_ft', 'side_road_width_ft']);
        });

        Schema::table('land_parcels', function (Blueprint $table): void {
            $table->dropColumn([
                'width_ft',
                'length_ft',
                'front_road_name',
                'front_road_width_ft',
                'north_boundary',
                'east_boundary',
                'south_boundary',
                'west_boundary',
            ]);
        });
    }
};
