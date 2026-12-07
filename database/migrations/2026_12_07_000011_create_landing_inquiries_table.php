<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('landing_inquiries', function (Blueprint $table): void {
            $table->id();
            $table->string('full_name', 120);
            $table->string('mobile', 20);
            $table->string('normalized_mobile', 15)->index();
            $table->string('preferred_area', 120);
            $table->string('plot_dimension', 120)->nullable();
            $table->string('inquiry_type', 64);
            $table->string('status', 32)->default('NEW')->index();
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('landing_inquiries');
    }
};
