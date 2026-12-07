<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_form_options', function (Blueprint $table): void {
            $table->id();
            $table->string('group_key', 48)->index();
            $table->string('label', 120);
            $table->string('value', 120);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();

            $table->unique(['group_key', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_form_options');
    }
};
