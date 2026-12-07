<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rank_slabs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('policy_version')->default(1)->index();
            $table->unsignedTinyInteger('rank_level');
            $table->string('rank_code', 32);
            $table->string('name', 64);
            $table->decimal('group_business_min', 15, 2);
            $table->decimal('group_business_max', 15, 2);
            $table->decimal('commission_rate', 5, 2);
            $table->decimal('self_business_target', 15, 2);
            $table->string('reward_name', 100)->nullable();
            $table->decimal('reward_value', 15, 2)->default(0.00);
            $table->boolean('is_draft')->default(true);
            $table->boolean('enabled')->default(false);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->timestamps();

            $table->unique(['policy_version', 'rank_level']);
            $table->unique(['policy_version', 'rank_code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rank_slabs');
    }
};
