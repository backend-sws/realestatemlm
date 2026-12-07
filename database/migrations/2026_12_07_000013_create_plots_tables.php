<?php

declare(strict_types=1);

use App\Enums\PlotStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->string('plot_number', 32);
            $table->decimal('area', 10, 2);
            $table->string('unit', 24)->default('sq.ft');
            $table->string('facing', 32)->nullable();
            $table->decimal('base_price', 15, 2);
            $table->decimal('premium_discount', 15, 2)->default(0.00);
            $table->string('status', 32)->default(PlotStatus::Available->value)->index();
            $table->foreignId('held_by_associate_id')->nullable()->constrained('associates')->nullOnDelete();
            $table->timestamp('hold_expires_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['project_id', 'plot_number']);
        });

        Schema::create('plot_price_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('plot_id')->constrained('plots')->cascadeOnDelete();
            $table->decimal('old_price', 15, 2);
            $table->decimal('new_price', 15, 2);
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plot_price_histories');
        Schema::dropIfExists('plots');
    }
};
