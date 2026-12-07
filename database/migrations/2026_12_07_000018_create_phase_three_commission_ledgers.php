<?php

declare(strict_types=1);

use App\Enums\CommissionStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('associate_business_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->decimal('self_business_delta', 15, 2)->default(0.00);
            $table->decimal('group_business_delta', 15, 2)->default(0.00);
            $table->string('period_key', 32)->index();
            $table->string('entry_type', 24)->default('CREDIT')->index();
            $table->foreignId('reversal_of_id')->nullable()->constrained('associate_business_ledgers')->nullOnDelete();
            $table->string('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['booking_id', 'associate_id', 'entry_type'], 'abl_booking_assoc_type_unique');
        });

        Schema::create('commission_ledgers', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('associate_id')->constrained('associates')->cascadeOnDelete();
            $table->string('income_type', 24)->index();
            $table->string('idempotency_key', 120)->unique();
            $table->unsignedSmallInteger('upline_depth')->default(0);
            $table->unsignedTinyInteger('rank_level')->default(1);
            $table->string('rank_name', 80)->default('Associate');
            $table->decimal('rank_snapshot_rate', 5, 2);
            $table->decimal('commission_base', 15, 2);
            $table->decimal('allocated_rate_below', 5, 2)->default(0.00);
            $table->decimal('differential_rate', 5, 2);
            $table->decimal('amount', 15, 2);
            $table->string('status', 24)->default(CommissionStatus::Eligible->value)->index();
            $table->unsignedInteger('policy_version')->default(1);
            $table->foreignId('reversal_of_id')->nullable()->constrained('commission_ledgers')->nullOnDelete();
            $table->string('decision_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['associate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commission_ledgers');
        Schema::dropIfExists('associate_business_ledgers');
    }
};
