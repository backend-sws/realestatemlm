<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 120);
            $table->string('mobile', 20);
            $table->string('normalized_mobile', 15)->index();
            $table->string('email', 150)->nullable();
            $table->string('normalized_email', 150)->nullable()->index();
            $table->string('city', 100)->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->string('source', 64)->default('DIRECT');
            $table->boolean('consent_given')->default(true);
            $table->foreignId('interested_project_id')->nullable()->constrained('projects')->nullOnDelete();
            $table->foreignId('interested_plot_id')->nullable()->constrained('plots')->nullOnDelete();
            $table->foreignId('owner_associate_id')->nullable()->constrained('associates')->nullOnDelete();
            $table->string('status', 32)->default('NEW')->index();
            $table->foreignId('duplicate_of_lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $table->foreignId('conflict_resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('resolution_notes')->nullable();
            $table->timestamp('first_touch_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('lead_activities', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 32)->default('NOTE');
            $table->text('notes');
            $table->timestamp('next_follow_up_at')->nullable();
            $table->timestamps();
        });

        Schema::create('site_visits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('lead_id')->constrained('leads')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->json('plot_options')->nullable();
            $table->foreignId('assigned_associate_id')->nullable()->constrained('associates')->nullOnDelete();
            $table->timestamp('scheduled_at');
            $table->string('outcome', 32)->default('SCHEDULED')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::table('landing_inquiries', function (Blueprint $table): void {
            $table->foreignId('converted_lead_id')->nullable()->after('assigned_to_user_id')->constrained('leads')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('landing_inquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('converted_lead_id');
        });
        Schema::dropIfExists('site_visits');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
