<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('company_name');
            $table->string('currency', 8)->default('INR');
            $table->string('timezone', 64)->default('Asia/Kolkata');
            $table->decimal('max_commission_cap', 5, 2)->default(18.00);
            $table->string('qualification_period', 32)->nullable();
            $table->string('self_target_mode', 32)->nullable();
            $table->boolean('entry_rank_enabled')->default(false);
            $table->string('commissionable_brokerage_rule', 64)->default('NET_CLEARED_EXCLUDING_GST_AND_EXTERNAL');
            $table->json('sale_eligibility_rule')->nullable();
            $table->string('rank_snapshot_timing', 32)->default('POST_CREDIT');
            $table->string('payout_cycle', 32)->default('MONTHLY');
            $table->decimal('min_payout_threshold', 15, 2)->default(0.00);
            $table->boolean('processing_charge_enabled')->default(false);
            $table->boolean('live_payout_enabled')->default(false);
            $table->unsignedInteger('policy_version')->default(1);
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
