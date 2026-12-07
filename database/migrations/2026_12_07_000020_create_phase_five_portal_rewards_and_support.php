<?php

declare(strict_types=1);

use App\Enums\RewardClaimStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reward_claims', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->foreignId('rank_slab_id')->constrained('rank_slabs')->cascadeOnDelete();
            $table->decimal('group_business_snapshot', 15, 2)->default(0.00);
            $table->decimal('self_business_snapshot', 15, 2)->default(0.00);
            $table->string('status', 24)->default(RewardClaimStatus::Eligible->value)->index();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('delivery_proof')->nullable();
            $table->string('remarks')->nullable();
            $table->timestamps();

            $table->unique(['associate_id', 'rank_slab_id'], 'rc_associate_slab_unique');
        });

        Schema::create('announcements', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 150);
            $table->text('body');
            $table->string('category', 32)->default('GENERAL')->index();
            $table->boolean('is_pinned')->default(false)->index();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('ticket_number', 32)->unique();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->string('category', 32)->default('GENERAL')->index();
            $table->string('subject', 150);
            $table->text('message');
            $table->string('status', 24)->default('OPEN')->index();
            $table->text('admin_reply')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('support_tickets');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('reward_claims');
    }
};
