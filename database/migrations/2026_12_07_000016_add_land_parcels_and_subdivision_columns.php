<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('land_parcels', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('parcel_code', 32);
            $table->string('name', 150);
            $table->string('survey_number', 100)->nullable();
            $table->decimal('total_area', 14, 2);
            $table->decimal('road_common_area', 14, 2)->default(0.00);
            $table->string('unit', 24)->default('sq.ft');
            $table->decimal('default_rate_per_unit', 12, 2)->nullable();
            $table->string('facing_default', 32)->nullable();
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['project_id', 'parcel_code']);
        });

        Schema::table('plots', function (Blueprint $table): void {
            $table->foreignId('land_parcel_id')->nullable()->after('project_id')->constrained('land_parcels')->nullOnDelete();
            $table->foreignId('parent_plot_id')->nullable()->after('land_parcel_id')->constrained('plots')->nullOnDelete();
            $table->string('block_sector', 32)->nullable()->after('plot_number')->index();
            $table->decimal('width_ft', 8, 2)->nullable()->after('unit');
            $table->decimal('length_ft', 8, 2)->nullable()->after('width_ft');
            $table->boolean('is_corner')->default(false)->after('facing');
            $table->boolean('is_subdivided_parent')->default(false)->after('status')->index();
        });
    }

    public function down(): void
    {
        Schema::table('plots', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('land_parcel_id');
            $table->dropConstrainedForeignId('parent_plot_id');
            $table->dropColumn([
                'block_sector',
                'width_ft',
                'length_ft',
                'is_corner',
                'is_subdivided_parent',
            ]);
        });

        Schema::dropIfExists('land_parcels');
    }
};
