<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->id();
            $table->string('project_code', 32)->unique();
            $table->string('name', 150);
            $table->string('promoter_name', 150)->nullable();
            $table->string('location', 200);
            $table->string('map_pin', 255)->nullable();
            $table->string('rera_number', 100)->nullable();
            $table->string('rera_status', 64)->default('PENDING_REVIEW');
            $table->json('documents')->nullable();
            $table->string('status', 32)->default('ACTIVE')->index();
            $table->boolean('is_featured_on_landing')->default(false)->index();
            $table->string('cover_image_path', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
