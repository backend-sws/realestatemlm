<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_media_items', function (Blueprint $table): void {
            $table->id();
            $table->string('type', 32)->index();
            $table->string('title', 200);
            $table->string('subtitle', 200)->nullable();
            $table->text('body')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_media_items');
    }
};
